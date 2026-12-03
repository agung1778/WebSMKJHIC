<?php

namespace App\Services;

use App\AI\LLM\GeminiClient;
use App\Models\InstaPost;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class InstagramAchievementExtractor
{
    private const MAX_IMAGE_BYTES = 10485760;

    public function __construct(
        protected GeminiClient $llm,
    ) {
    }

    /**
     * Ambil gambar, caption, dan metadata prestasi dari URL postingan Instagram.
     *
     * @return array{
     *     title: string,
     *     category: string,
     *     level: string,
     *     winner: string,
     *     date: string,
     *     description: string,
     *     image_path: string,
     *     image_url: string,
     *     post_url: string,
     *     raw_caption: string,
     *     extracted_by: string
     * }
     */
    public function fetchFromUrl(string $postUrl): array
    {
        $postUrl = trim($postUrl);
        if (! filter_var($postUrl, FILTER_VALIDATE_URL)) {
            throw new RuntimeException('URL postingan Instagram tidak valid.');
        }

        $shortcode = $this->extractShortcode($postUrl);

        // Cek apakah postingan ini sudah pernah tersimpan di feed Instagram lokal.
        $existing = InstaPost::query()
            ->where('post_url', $postUrl)
            ->when($shortcode, fn ($q) => $q->orWhere('instagram_media_id', $shortcode))
            ->first();

        try {
            $response = Http::timeout(15)
                ->withHeaders([
                    'User-Agent' => 'facebookexternalhit/1.1 (+https://smkamaliah.sch.id)',
                    'Accept-Language' => 'id-ID,id;q=0.9,en-US;q=0.8,en;q=0.7',
                ])
                ->get($postUrl);
        } catch (Throwable $e) {
            if ($existing && $existing->path && Storage::disk('public')->exists($existing->path)) {
                return $this->fetchFromInstaPost($existing);
            }

            throw new RuntimeException('Gagal menghubungi Instagram: ' . $e->getMessage(), 0, $e);
        }

        if (! $response->successful()) {
            if ($existing && $existing->path && Storage::disk('public')->exists($existing->path)) {
                return $this->fetchFromInstaPost($existing);
            }

            throw new RuntimeException('Instagram mengembalikan status HTTP ' . $response->status() . '. Pastikan postingan bersifat publik.');
        }

        $html = (string) $response->body();

        $rawCaption = $this->extractFullCaption($html);
        if ($rawCaption === '' && $existing && ! blank($existing->caption)) {
            $rawCaption = (string) $existing->caption;
        }

        $imageUrl = $this->extractMetaContent($html, 'og:image')
            ?: $this->extractMetaContent($html, 'twitter:image');

        $imagePath = null;
        if ($imageUrl) {
            $imageUrl = html_entity_decode($imageUrl, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $imagePath = $this->downloadAchievementImage($imageUrl, $shortcode ?? substr(hash('sha256', $postUrl), 0, 16));
        }

        if (! $imagePath && $existing && $existing->path && Storage::disk('public')->exists($existing->path)) {
            $imagePath = $this->copyImageToAchievementDisk($existing->path, $shortcode ?? ('post_' . $existing->id));
        }

        if (! $imagePath) {
            throw new RuntimeException('Foto postingan Instagram tidak dapat diambil otomatis. Pastikan postingan publik atau pilih dari Feed Instagram.');
        }

        $date = $this->extractDateFromHtml($html)
            ?? ($existing?->created_at?->format('Y-m-d'))
            ?? now()->format('Y-m-d');

        $extracted = $this->extractFields($rawCaption, $date, $imagePath);

        return array_merge($extracted, [
            'image_path' => $imagePath,
            'image_url' => asset('storage/' . $imagePath),
            'post_url' => $postUrl,
            'raw_caption' => $rawCaption,
        ]);
    }

    /**
     * Ambil data & ekstrak prestasi dari entri InstaPost yang sudah ada di database.
     *
     * @return array<string, string>
     */
    public function fetchFromInstaPost(InstaPost $post): array
    {
        $path = (string) ($post->path ?? '');
        $key = $post->instagram_media_id ?: ('post_' . $post->id);

        if ($path !== '' && Storage::disk('public')->exists($path)) {
            $imagePath = $this->copyImageToAchievementDisk($path, $key);
        } elseif ($path !== '' && is_file(public_path($path))) {
            $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg';
            $safeKey = preg_replace('/[^A-Za-z0-9_-]/', '', $key) ?: 'ig';
            $imagePath = 'achievement_images/ig-' . $safeKey . '-' . time() . '.' . $ext;
            Storage::disk('public')->put($imagePath, (string) file_get_contents(public_path($path)));
        } else {
            throw new RuntimeException('File gambar pada postingan Instagram ini tidak ditemukan di penyimpanan.');
        }

        $rawCaption = trim((string) ($post->caption ?? ''));
        $date = $post->created_at ? $post->created_at->format('Y-m-d') : now()->format('Y-m-d');

        $extracted = $this->extractFields($rawCaption, $date, $imagePath);

        return array_merge($extracted, [
            'image_path' => $imagePath,
            'image_url' => asset('storage/' . $imagePath),
            'post_url' => (string) ($post->post_url ?? ''),
            'raw_caption' => $rawCaption,
        ]);
    }

    /**
     * Ekstrak field terstruktur (nama prestasi, kategori, tingkatan, pemenang, deskripsi)
     * dari caption Instagram menggunakan AI LLM (jika aktif) + fallback parser heuristik.
     *
     * @return array{
     *     title: string,
     *     category: string,
     *     level: string,
     *     winner: string,
     *     date: string,
     *     description: string,
     *     extracted_by: string
     * }
     */
    public function extractFields(string $rawCaption, ?string $date = null, ?string $imageStoragePath = null): array
    {
        $cleanDate = $this->normalizeDate($date);
        $heuristic = $this->extractWithHeuristics($rawCaption, $cleanDate);

        if (! $this->llm->isAvailable()) {
            return $heuristic;
        }

        $hasImage = $imageStoragePath !== null
            && $imageStoragePath !== ''
            && Storage::disk('public')->exists($imageStoragePath);

        if ($rawCaption === '' && ! $hasImage) {
            return $heuristic;
        }

        $aiResult = $this->extractWithLlm($rawCaption, $hasImage ? $imageStoragePath : null);
        if (! is_array($aiResult)) {
            return $heuristic;
        }

        $category = in_array($aiResult['category'] ?? '', ['Individual', 'Institutional'], true)
            ? $aiResult['category']
            : $heuristic['category'];

        $title = $this->cleanSingleLine((string) ($aiResult['title'] ?? ''));
        $level = $this->cleanSingleLine((string) ($aiResult['level'] ?? ''));
        $winner = $this->cleanSingleLine((string) ($aiResult['winner'] ?? ''));
        $description = trim((string) ($aiResult['description'] ?? ''));

        return [
            'title' => $title !== '' ? mb_substr($title, 0, 255) : $heuristic['title'],
            'category' => $category,
            'level' => $level !== '' ? mb_substr($level, 0, 255) : $heuristic['level'],
            'winner' => $winner !== '' ? mb_substr($winner, 0, 255) : $heuristic['winner'],
            'date' => $cleanDate,
            'description' => $description !== '' ? $description : $heuristic['description'],
            'extracted_by' => ($hasImage ? 'ai_vision_' : 'ai_') . $this->llm->provider(),
        ];
    }

    /**
     * Gunakan AI LLM / Vision (Gemini / Groq) untuk mengekstrak field prestasi
     * dari GAMBAR poster/sertifikat + caption Instagram.
     *
     * @return array<string, string>|null
     */
    protected function extractWithLlm(string $rawCaption, ?string $imageStoragePath = null): ?array
    {
        $captionSection = $rawCaption !== ''
            ? "Caption Instagram:\n\"\"\"\n{$rawCaption}\n\"\"\"\n\n"
            : "Caption Instagram: (kosong)\n\n";

        $prompt = "Ekstrak informasi prestasi sekolah dari GAMBAR poster/sertifikat Instagram (bila dilampirkan) dan caption postingan Instagram berikut ke dalam format JSON murni.\n"
            . "PENTING: Sering kali nama prestasi, peringkat juara (misal Juara 1 / Juara 2 / Medali Emas), tingkatan lomba, atau nama pemenang tertulis jelas di DALAM GAMBAR poster, bukan di caption. Bacalah teks pada gambar dengan teliti dan prioritaskan info juara/prestasi dari gambar bila caption tidak menyebutkannya.\n\n"
            . $captionSection
            . "Aturan output:\n"
            . "- Balas HANYA dengan objek JSON valid tanpa markdown code fence atau teks tambahan.\n"
            . "- Field wajib:\n"
            . "  1. \"title\": Nama prestasi / peringkat juara yang ringkas dan jelas (contoh: \"Juara 1 LKS Web Technologies\", maks 120 karakter).\n"
            . "  2. \"category\": Pilih tepat satu: \"Individual\" (jika diraih siswa/guru/tim spesifik) atau \"Institutional\" (jika penghargaan untuk sekolah/institusi SMK Amaliah).\n"
            . "  3. \"level\": Tingkatan kejuaraan/penghargaan (contoh: \"Sekolah\", \"Kecamatan\", \"Kabupaten\", \"Provinsi\", \"Nasional\", \"Internasional\").\n"
            . "  4. \"winner\": Nama pemenang atau penerima prestasi (nama siswa/siswi/tim/institusi).\n"
            . "  5. \"description\": Deskripsi prestasi yang rapi dalam Bahasa Indonesia (2-4 kalimat, gabungkan detail dari gambar dan caption tanpa spam hashtag).";

        $raw = null;
        if ($imageStoragePath !== null && Storage::disk('public')->exists($imageStoragePath)) {
            $bytes = (string) Storage::disk('public')->get($imageStoragePath);
            $ext = strtolower(pathinfo($imageStoragePath, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'png' => 'image/png',
                'webp' => 'image/webp',
                default => 'image/jpeg',
            };
            $raw = $this->llm->generateWithImage($prompt, $bytes, $mime);
        } else {
            $raw = $this->llm->generate($prompt, '', []);
        }
        if (! is_string($raw) || trim($raw) === '') {
            return null;
        }

        // Bersihkan kemungkinan code fence ```json ... ```
        $jsonText = trim($raw);
        $jsonText = preg_replace('/^```(?:json)?\s*/i', '', $jsonText);
        $jsonText = preg_replace('/\s*```$/', '', (string) $jsonText);

        if (preg_match('/\{[\s\S]*\}/', (string) $jsonText, $m)) {
            $decoded = json_decode($m[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }

    /**
     * Parser heuristik Bahasa Indonesia (100% offline fallback).
     *
     * @return array{
     *     title: string,
     *     category: string,
     *     level: string,
     *     winner: string,
     *     date: string,
     *     description: string,
     *     extracted_by: string
     * }
     */
    protected function extractWithHeuristics(string $rawCaption, string $date): array
    {
        $captionNoTags = $this->stripTrailingHashtags($rawCaption);
        $cleanText = $this->cleanSingleLine($captionNoTags);

        $level = $this->detectLevel($captionNoTags);
        $category = $this->detectCategory($captionNoTags);
        $winner = $this->detectWinner($captionNoTags, $category);
        $title = $this->detectTitle($captionNoTags, $cleanText);
        $description = $captionNoTags !== ''
            ? $captionNoTags
            : 'Prestasi membanggakan yang didokumentasikan melalui Instagram resmi SMK Amaliah 1 & 2 Ciawi.';

        return [
            'title' => $title,
            'category' => $category,
            'level' => $level,
            'winner' => $winner,
            'date' => $date,
            'description' => $description,
            'extracted_by' => 'smart_parser',
        ];
    }

    protected function detectLevel(string $text): string
    {
        $map = [
            'Internasional' => '/\b(internasional|international|world|asean|asia|global)\b/i',
            'Nasional' => '/\b(nasional|national|se-?indonesia|indonesia)\b/i',
            'Provinsi' => '/\b(provinsi|propinsi|jawa\s*barat|jabar|se-?jawa\s*barat)\b/i',
            'Kabupaten' => '/\b(kabupaten|kab\.|kota|bogor|jabodetabek|se-?bogor|wilayah)\b/i',
            'Kecamatan' => '/\b(kecamatan|kec\.|ciawi)\b/i',
            'Sekolah' => '/\b(sekolah|internal|antar\s*kelas|class\s*meeting)\b/i',
        ];

        foreach ($map as $label => $pattern) {
            if (preg_match($pattern, $text)) {
                return $label;
            }
        }

        return 'Kabupaten';
    }

    protected function detectCategory(string $text): string
    {
        $institutionalPatterns = [
            '/\b(akreditasi|sekolah\s+(?:terbaik|unggul|adiwiyata|ramah\s+anak|penggerak)|penghargaan\s+(?:sekolah|institusi|lembaga))\b/i',
            '/\b(smk\s+amaliah\s+(?:1|2|1\s*&\s*2)\s+(?:meraih|mendapat|dinobatkan|terpilih))\b/i',
        ];

        foreach ($institutionalPatterns as $pattern) {
            if (preg_match($pattern, $text)) {
                return 'Institutional';
            }
        }

        if (preg_match('/\b(siswa|siswi|ananda|peserta\s+didik|tim|regu|juara\s+[123]|medali|harapan\s+[123])\b/i', $text)) {
            return 'Individual';
        }

        if (preg_match('/\b(institusi|lembaga|sekolah)\b/i', $text)) {
            return 'Institutional';
        }

        return 'Individual';
    }

    protected function detectWinner(string $text, string $category): string
    {
        // Pola eksplisit: "Pemenang: ...", "Peraih: ...", "Oleh: ..."
        $explicitPatterns = [
            '/(?:pemenang|peraih|penerima|nama\s+(?:siswa|pemenang|tim)|juara\s+oleh)\s*[:\-]\s*([^\n\r]+)/iu',
            '/(?:selamat\s+(?:kepada|untuk|buat)|congratulations\s+(?:to)?)\s+(?:ananda|saudara|saudari|tim|siswa|siswi)?\s*([A-Za-z0-9\s.,&\'-]{2,70}?)(?=\s+(?:kelas|jurusan|dari|yang|atas|sebagai|meraih|berhasil|pada|di)\b|[.,!\n\r]|$)/iu',
            '/(?:diraih\s+oleh|dimenangkan\s+oleh|atas\s+nama|ananda)\s+([A-Za-z0-9\s.,&\'-]{2,70}?)(?=\s+(?:kelas|jurusan|dari|yang|atas|sebagai|meraih|berhasil|pada|di)\b|[.,!\n\r]|$)/iu',
        ];

        foreach ($explicitPatterns as $pattern) {
            if (preg_match($pattern, $text, $m)) {
                $candidate = $this->cleanSingleLine($m[1]);
                if ($candidate !== '' && mb_strlen($candidate) >= 2) {
                    return mb_substr($candidate, 0, 120);
                }
            }
        }

        if ($category === 'Institutional') {
            return 'SMK Amaliah 1 & 2 Ciawi';
        }

        return 'Siswa/i SMK Amaliah 1 & 2';
    }

    protected function detectTitle(string $captionNoTags, string $fallbackSingleLine): string
    {
        // Cari frasa juara / medali / penghargaan yang spesifik
        if (preg_match('/((?:juara|medali|penghargaan|pemenang|best|harapan)\s+[^\n\r.!]{4,110})/iu', $captionNoTags, $m)) {
            $title = $this->cleanSingleLine($m[1]);
            if ($title !== '') {
                return mb_substr($title, 0, 140);
            }
        }

        // Ambil baris pertama yang bermakna
        $lines = preg_split('/\r\n|\r|\n/', $captionNoTags) ?: [];
        foreach ($lines as $line) {
            $clean = $this->cleanSingleLine($line);
            if (mb_strlen($clean) >= 6) {
                return mb_substr($clean, 0, 140);
            }
        }

        if ($fallbackSingleLine !== '') {
            return mb_substr($fallbackSingleLine, 0, 140);
        }

        return 'Prestasi SMK Amaliah 1 & 2';
    }

    protected function extractFullCaption(string $html): string
    {
        $raw = $this->extractMetaContent($html, 'og:description')
            ?: $this->extractMetaContent($html, 'description')
            ?: $this->extractMetaContent($html, 'og:title')
            ?: '';

        $caption = trim(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $caption = (string) preg_replace('/\s*[\x{2022}\x{00B7}]\s*Instagram photos and videos.*$/iu', '', $caption);

        // Format umum og:description Instagram: "123 likes, 4 comments - username on Month Day, Year: \"CAPTION\""
        if (preg_match('/^\d+\s+likes?,\s+\d+\s+comments?\s+-\s+.+?:\s*"([\s\S]+)"\.?$/iu', $caption, $m)) {
            $caption = trim($m[1]);
        }

        if (strcasecmp($caption, 'Instagram') === 0) {
            return '';
        }

        return $caption;
    }

    protected function extractDateFromHtml(string $html): ?string
    {
        // 1. Meta tag published time
        $publishedTime = $this->extractMetaContent($html, 'article:published_time');
        if ($publishedTime) {
            try {
                return Carbon::parse($publishedTime)->timezone(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d');
            } catch (Throwable) {
            }
        }

        // 2. Tag <time datetime="...">
        if (preg_match('/<time[^>]+datetime=["\']([^"\']+)["\']/i', $html, $m)) {
            try {
                return Carbon::parse($m[1])->timezone(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d');
            } catch (Throwable) {
            }
        }

        // 3. JSON-LD / embedded JSON uploadDate / datePublished
        if (preg_match('/"(?:uploadDate|datePublished)"\s*:\s*"([^"]+)"/i', $html, $m)) {
            try {
                return Carbon::parse($m[1])->timezone(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d');
            } catch (Throwable) {
            }
        }

        // 4. Embedded Instagram JSON Unix timestamp ("taken_at_timestamp": 1763164800 / "taken_at": 1763164800)
        if (preg_match('/"(?:taken_at_timestamp|taken_at)"\s*:\s*(\d{9,12})/i', $html, $m)) {
            try {
                return Carbon::createFromTimestamp((int) $m[1], config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d');
            } catch (Throwable) {
            }
        }

        // 5. Format og:description Instagram ("... on November 15, 2026:")
        $raw = $this->extractMetaContent($html, 'og:description') ?? '';
        if (preg_match('/\bon\s+([A-Z][a-z]+\s+\d{1,2},\s+\d{4})\s*:/', $raw, $m)) {
            try {
                return Carbon::parse($m[1])->format('Y-m-d');
            } catch (Throwable) {
            }
        }

        return null;
    }

    protected function downloadAchievementImage(string $imageUrl, string $key): ?string
    {
        if (! filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($imageUrl);
        $host = strtolower((string) ($parts['host'] ?? ''));
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $allowedHost = str_ends_with($host, '.cdninstagram.com')
            || str_ends_with($host, '.fbcdn.net')
            || str_ends_with($host, '.instagram.com');

        if ($scheme !== 'https' || ! $allowedHost) {
            return null;
        }

        try {
            $imgResponse = Http::timeout(15)->get($imageUrl);
        } catch (Throwable) {
            return null;
        }

        if (! $imgResponse->successful()) {
            return null;
        }

        $contentType = strtolower(trim(explode(';', (string) $imgResponse->header('Content-Type'))[0]));
        $extensions = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (! isset($extensions[$contentType])) {
            $detected = @getimagesizefromstring($imgResponse->body());
            $mime = is_array($detected) ? (string) ($detected['mime'] ?? '') : '';
            if (! isset($extensions[$mime])) {
                return null;
            }
            $contentType = $mime;
        }

        $body = $imgResponse->body();
        if ($body === '' || strlen($body) > self::MAX_IMAGE_BYTES) {
            return null;
        }

        $safeKey = preg_replace('/[^A-Za-z0-9_-]/', '', $key) ?: substr(hash('sha256', $imageUrl), 0, 16);
        $path = 'achievement_images/ig-' . $safeKey . '-' . time() . '.' . $extensions[$contentType];
        Storage::disk('public')->put($path, $body);

        return $path;
    }

    protected function copyImageToAchievementDisk(string $sourcePath, string $key): string
    {
        $ext = pathinfo($sourcePath, PATHINFO_EXTENSION) ?: 'jpg';
        $safeKey = preg_replace('/[^A-Za-z0-9_-]/', '', $key) ?: 'ig';
        $destPath = 'achievement_images/ig-' . $safeKey . '-' . time() . '.' . $ext;

        $content = Storage::disk('public')->get($sourcePath);
        Storage::disk('public')->put($destPath, $content);

        return $destPath;
    }

    protected function extractShortcode(string $url): ?string
    {
        return preg_match('~/(?:p|reel|reels|tv)/([A-Za-z0-9_-]+)~i', $url, $matches)
            ? $matches[1]
            : null;
    }

    protected function extractMetaContent(string $html, string $property): ?string
    {
        $pattern = '/<meta[^>]+(?:property|name)=["\']' . preg_quote($property, '/') . '["\'][^>]+content=["\']([^"\']+)["\'][^>]*>/i';
        if (preg_match($pattern, $html, $m)) {
            return $m[1];
        }

        $pattern2 = '/<meta[^>]+content=["\']([^"\']+)["\'][^>]+(?:property|name)=["\']' . preg_quote($property, '/') . '["\'][^>]*>/i';
        if (preg_match($pattern2, $html, $m)) {
            return $m[1];
        }

        return null;
    }

    protected function stripTrailingHashtags(string $text): string
    {
        $cleaned = trim(str_replace(["\r\n", "\r"], "\n", $text));
        // Hapus blok hashtag di akhir atau hashtag berdiri sendiri
        $cleaned = (string) preg_replace('/(?:\s+#[\p{L}\p{N}_]+)+/u', '', $cleaned);
        $cleaned = (string) preg_replace('/^#[\p{L}\p{N}_]+\s*/mu', '', $cleaned);

        return trim($cleaned);
    }

    protected function cleanSingleLine(string $text): string
    {
        // Hapus emoji/simbol non-teks yang berlebihan agar judul dan nama rapi
        $clean = preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}]/u', '', $text);
        $clean = preg_replace('/\s+/u', ' ', (string) $clean);

        return trim((string) $clean, " \t\n\r\0\x0B\"'");
    }

    protected function normalizeDate(?string $date): string
    {
        if (! $date) {
            return now()->format('Y-m-d');
        }

        try {
            return Carbon::parse($date)->format('Y-m-d');
        } catch (Throwable) {
            return now()->format('Y-m-d');
        }
    }
}
