<?php

namespace App\AI\LLM;

use App\Models\AiSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiClient
{
    protected string $provider;
    protected string $apiKey;
    protected string $model;
    protected int $timeout;
    protected float $temperature;
    protected int $maxTokens;
    protected ?string $customSystemPrompt;
    protected bool $isEnabled;
    /** @var array{prompt_tokens:int,completion_tokens:int,total_tokens:int} */
    protected array $lastUsage = ['prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0];

    public function __construct(
        ?string $apiKey = null,
        ?string $model = null,
        ?int $timeout = null,
        ?float $temperature = null,
        ?int $maxTokens = null,
        ?string $customSystemPrompt = null,
        ?string $provider = null
    ) {
        $setting = null;
        try {
            $setting = class_exists(AiSetting::class) ? AiSetting::current() : null;
        } catch (Throwable) {
            $setting = null;
        }

        $this->provider = $provider
            ?? ($setting?->provider ?? (string) config('ai.llm.driver', 'gemini'));

        $this->apiKey = $apiKey
            ?? ($setting?->api_key ? trim($setting->api_key) : (string) config('ai.llm.api_key', ''));

        $this->model = $model
            ?? ($setting?->model ?? (string) config('ai.llm.model', 'gemini-1.5-flash'));

        $this->timeout = $timeout
            ?? (int) config('ai.llm.timeout', 8);

        $this->temperature = $temperature
            ?? (float) ($setting?->temperature ?? config('ai.llm.temperature', 0.4));

        $this->maxTokens = $maxTokens
            ?? (int) ($setting?->max_tokens ?? config('ai.llm.max_tokens', 800));

        $this->customSystemPrompt = $customSystemPrompt
            ?? ($setting?->system_prompt ?? config('ai.llm.system_prompt'));

        $this->isEnabled = $setting ? (bool) $setting->is_enabled : (bool) config('ai.llm.enabled', true);
    }

    /**
     * Memeriksa apakah client siap digunakan (ada API Key & provider aktif).
     */
    public function isAvailable(): bool
    {
        if (! $this->isEnabled || $this->provider === 'local') {
            return false;
        }

        return ! empty($this->apiKey);
    }

    public function provider(): string
    {
        return $this->provider;
    }

    public function model(): string
    {
        return $this->model;
    }

    /**
     * @return array{prompt_tokens:int,completion_tokens:int,total_tokens:int}
     */
    public function lastUsage(): array
    {
        return $this->lastUsage;
    }

    protected function resetUsage(): void
    {
        $this->lastUsage = ['prompt_tokens' => 0, 'completion_tokens' => 0, 'total_tokens' => 0];
    }

    /**
     * Menghasilkan jawaban menggunakan API LLM (Gemini atau Groq) dengan konteks RAG.
     */
    public function generate(string $question, string $context = '', array $history = []): ?string
    {
        $this->resetUsage();

        if (! $this->isAvailable()) {
            return null;
        }

        if ($this->provider === 'groq') {
            return $this->generateWithGroq($question, $context, $history);
        }

        return $this->generateWithGemini($question, $context, $history);
    }

    /**
     * Menguji koneksi API ke penyedia AI gratis (Gemini / Groq).
     *
     * @return array{success: bool, message: string, provider: string, model: string}
     */
    public function testConnection(): array
    {
        if (empty($this->apiKey)) {
            return [
                'success' => false,
                'message' => 'API Key masih kosong. Silakan masukkan API Key Anda terlebih dahulu.',
                'provider' => $this->provider,
                'model' => $this->model,
            ];
        }

        if ($this->provider === 'local') {
            return [
                'success' => true,
                'message' => 'Mesin AI Lokal aktif (beroperasi mandiri tanpa API Key).',
                'provider' => 'local',
                'model' => 'local-rag',
            ];
        }

        try {
            $testPrompt = 'Halo! Mohon jawab singkat dalam 1 kalimat ramah: "Koneksi AI SMK Amaliah aktif dan siap digunakan."';

            if ($this->provider === 'groq') {
                $reply = $this->callGroqApi([
                    ['role' => 'user', 'content' => $testPrompt],
                ], 50);
            } else {
                $reply = $this->callGeminiApi([
                    ['role' => 'user', 'parts' => [['text' => $testPrompt]]],
                ], 'Anda adalah AI asisten sekolah.', 50);
            }

            if (! empty($reply)) {
                return [
                    'success' => true,
                    'message' => 'Koneksi berhasil! Respon AI: "' . $reply . '"',
                    'provider' => $this->provider,
                    'model' => $this->model,
                ];
            }

            return [
                'success' => false,
                'message' => 'Penyedia AI tidak mengembalikan respon. Pastikan API Key dan nama model valid.',
                'provider' => $this->provider,
                'model' => $this->model,
            ];
        } catch (Throwable $e) {
            return [
                'success' => false,
                'message' => 'Gagal terhubung ke API: ' . $e->getMessage(),
                'provider' => $this->provider,
                'model' => $this->model,
            ];
        }
    }

    /**
     * Proses analisis penalaran mandiri ("Dia berpikir jawaban yang cocok itu apa"):
     * AI menganalisis pertanyaan pengunjung yang belum terjawab / kurang akurat
     * dan merumuskan draft jawaban terbaik berdasarkan konteks sekolah.
     */
    public function reasonAnswer(string $question, string $context = ''): ?string
    {
        if (! $this->isAvailable()) {
            return null;
        }

        $prompt = "Berikut adalah pertanyaan yang diajukan oleh pengunjung website SMK Amaliah:\n"
            . "\"{$question}\"\n\n"
            . "TUGAS PEMBELAJARAN MANDIRI:\n"
            . "1. Analisis pertanyaan tersebut secara mendalam.\n"
            . "2. Rumuskan jawaban resmi terbaik yang akurat, ramah, dan berbobot berdasarkan data sekolah.\n"
            . "3. Jawaban ini akan disimpan sebagai pengetahuan permanen sekolah agar ke depan bot langsung bisa menjawabnya.\n"
            . "4. Jika terkait biaya/pendaftaran yang belum ada nominalnya di data, arahkan ke Panitia SPMB di WhatsApp 0856-4901-1449.\n"
            . "5. Format jawaban langsung dalam bentuk teks jawaban akhir (tanpa kata pembuka seperti 'Tentu, ini jawabannya').";

        return $this->generate($prompt, $context, []);
    }

    /**
     * Analisis teks + gambar (Multimodal Vision) menggunakan Gemini atau Groq Vision.
     */
    public function generateWithImage(string $prompt, string $imageBytes, string $mimeType = 'image/jpeg'): ?string
    {
        if (! $this->isAvailable() || $imageBytes === '') {
            return null;
        }

        $base64 = base64_encode($imageBytes);
        $systemInstruction = 'Anda adalah asisten ekstraksi data prestasi sekolah yang teliti membaca teks pada gambar poster, sertifikat, dan caption.';

        if ($this->provider === 'groq') {
            $endpoint = 'https://api.groq.com/openai/v1/chat/completions';
            $payload = [
                'model' => 'meta-llama/llama-4-scout-17b-16e-instruct',
                'messages' => [
                    ['role' => 'system', 'content' => $systemInstruction],
                    [
                        'role' => 'user',
                        'content' => [
                            ['type' => 'text', 'text' => $prompt],
                            [
                                'type' => 'image_url',
                                'image_url' => [
                                    'url' => "data:{$mimeType};base64,{$base64}",
                                ],
                            ],
                        ],
                    ],
                ],
                'temperature' => $this->temperature,
                'max_tokens' => $this->maxTokens,
            ];

            try {
                $response = Http::withHeaders([
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $this->apiKey,
                ])->timeout($this->timeout)->post($endpoint, $payload);

                if ($response->successful()) {
                    $reply = $response->json('choices.0.message.content');
                    if (is_string($reply) && trim($reply) !== '') {
                        return trim($reply);
                    }
                }
            } catch (Throwable $e) {
                Log::warning('Groq Vision exception occurred: ' . $e->getMessage());
            }

            // Fallback ke text-only jika model vision gagal
            return $this->generate($prompt, '', []);
        }

        $contents = [
            [
                'role' => 'user',
                'parts' => [
                    ['text' => $prompt],
                    [
                        'inline_data' => [
                            'mime_type' => $mimeType,
                            'data' => $base64,
                        ],
                    ],
                ],
            ],
        ];

        return $this->callGeminiApi($contents, $systemInstruction, $this->maxTokens);
    }

    /**
     * Handler untuk Google Gemini API
     */
    protected function generateWithGemini(string $question, string $context = '', array $history = []): ?string
    {
        $systemInstruction = $this->buildSystemInstruction($context);
        $contents = $this->buildGeminiContents($question, $history);

        return $this->callGeminiApi($contents, $systemInstruction, $this->maxTokens);
    }

    protected function callGeminiApi(array $contents, string $systemInstruction, int $maxTokens): ?string
    {
        $endpoint = sprintf(
            'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent?key=%s',
            urlencode($this->model),
            $this->apiKey
        );

        $payload = [
            'systemInstruction' => [
                'parts' => [
                    ['text' => $systemInstruction],
                ],
            ],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => $this->temperature,
                'maxOutputTokens' => $maxTokens,
            ],
        ];

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])
            ->timeout($this->timeout)
            ->post($endpoint, $payload);

            if ($response->successful()) {
                $data = $response->json();
                $usage = $data['usageMetadata'] ?? [];
                $this->lastUsage = [
                    'prompt_tokens' => (int) ($usage['promptTokenCount'] ?? 0),
                    'completion_tokens' => (int) ($usage['candidatesTokenCount'] ?? 0),
                    'total_tokens' => (int) ($usage['totalTokenCount'] ?? 0),
                ];

                $reply = $data['candidates'][0]['content']['parts'][0]['text'] ?? null;

                if (! empty($reply)) {
                    return trim($reply);
                }
            }

            Log::warning('Gemini API call returned non-success', [
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
            ]);

            return null;
        } catch (Throwable $e) {
            Log::warning('Gemini API exception occurred: ' . $e->getMessage(), [
                'model' => $this->model,
            ]);

            return null;
        }
    }

    /**
     * Handler untuk Groq API (OpenAI-compatible)
     */
    protected function generateWithGroq(string $question, string $context = '', array $history = []): ?string
    {
        $systemInstruction = $this->buildSystemInstruction($context);

        $messages = [
            ['role' => 'system', 'content' => $systemInstruction],
        ];

        // Riwayat
        $recentHistory = array_slice($history, -6);
        foreach ($recentHistory as $turn) {
            $role = ($turn['role'] ?? 'user') === 'user' ? 'user' : 'assistant';
            $text = trim($turn['message'] ?? '');
            if ($text !== '') {
                $messages[] = ['role' => $role, 'content' => $text];
            }
        }

        $messages[] = ['role' => 'user', 'content' => $question];

        return $this->callGroqApi($messages, $this->maxTokens);
    }

    protected function callGroqApi(array $messages, int $maxTokens): ?string
    {
        $endpoint = 'https://api.groq.com/openai/v1/chat/completions';

        $payload = [
            'model' => $this->model,
            'messages' => $messages,
            'temperature' => $this->temperature,
            'max_tokens' => $maxTokens,
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])
            ->timeout($this->timeout)
            ->post($endpoint, $payload);

            if ($response->successful()) {
                $data = $response->json();
                $usage = $data['usage'] ?? [];
                $this->lastUsage = [
                    'prompt_tokens' => (int) ($usage['prompt_tokens'] ?? 0),
                    'completion_tokens' => (int) ($usage['completion_tokens'] ?? 0),
                    'total_tokens' => (int) ($usage['total_tokens'] ?? 0),
                ];

                $reply = $data['choices'][0]['message']['content'] ?? null;

                if (! empty($reply)) {
                    return trim($reply);
                }
            }

            Log::warning('Groq API call returned non-success', [
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
            ]);

            return null;
        } catch (Throwable $e) {
            Log::warning('Groq API exception occurred: ' . $e->getMessage(), [
                'model' => $this->model,
            ]);

            return null;
        }
    }

    /**
     * Membangun instruksi sistem dengan konteks RAG.
     */
    protected function buildSystemInstruction(string $context): string
    {
        if ($this->customSystemPrompt) {
            $base = $this->customSystemPrompt;
        } else {
            $school = config('ai.school', 'SMK Amaliah 1 & 2 Ciawi');
            $name = config('ai.name', 'Tanya Amaliah');

            $base = "Anda adalah {$name}, asisten kecerdasan buatan resmi untuk website {$school} (Ciawi, Bogor, Jawa Barat).\n"
                . "Tugas utama Anda adalah memberikan informasi yang akurat, terpercaya, dan ramah kepada calon siswa, siswa, orang tua, dan masyarakat.\n\n"
                . "FAKTA KUNCI SEKOLAH:\n"
                . "- SMK Amaliah terdiri dari dua unit di bawah naungan Yayasan YPSPIAI dan pembinaan Universitas Djuanda (UNIDA):\n"
                . "  * SMK Amaliah 1 (Teknologi Informasi & Desain Kreatif): Jurusan PPLG, TJKT, DKV, dan Animasi. Kepala Sekolah: Isma Tri Pamungkas, S.Pd., Gr.\n"
                . "  * SMK Amaliah 2 (Bisnis, Manajemen & Pariwisata): Jurusan AKL (Akuntansi), MP (Manajemen Perkantoran), BR (Bisnis Retail), LPS (Perbankan Syariah), dan DPB (Desain Busana). Kepala Sekolah: Amirudin Muslim, M.M., M.Pd., Gr.\n"
                . "- Visi Sekolah: 'Menjadi Sekolah Menengah Kejuruan Berkualitas Yang Menyatu Dalam Tauhid'.\n"
                . "- Kontak Resmi: WhatsApp 0856-4901-1449 / 0856-1922-827, Alamat: Jl. Raya Tol Jagorawi No.1, Ciawi, Bogor 16720.\n\n"
                . "ATURAN ANTI-HALUSINASI (GROUNDING KETAT):\n"
                . "1. HANYA gunakan fakta dari KONTEKS DATA SEKOLAH dan FAKTA KUNCI di atas sebagai sumber kebenaran.\n"
                . "2. JANGAN PERNAH membuat fakta palsu, mengarang jurusan di luar 9 jurusan resmi, atau menyebut pimpinan yang salah.\n"
                . "3. Mengenai biaya pendaftaran/SPP/uang gedung: Jika nominal pasti tidak tertulis di konteks, jelaskan bahwa rincian biaya dapat diperoleh resmi melalui Panitia SPMB di WhatsApp 0856-4901-1449 / 0856-1922-827 atau website, jangan pernah mengarang nominal uang.\n"
                . "4. Jika informasi belum tersedia di data sekolah, sampaikan dengan jujur dan ramah serta tawarkan bantuan lain seputar jurusan, SPMB, fasilitas, ekstrakurikuler, atau kontak sekolah.\n"
                . "5. Format jawaban menggunakan Markdown yang rapi: gunakan poin/bullet list jika memuat beberapa item dan pertebal kata kunci penting agar mudah dibaca.";
        }

        if (trim($context) !== '') {
            $base .= "\n\n--- KONTEKS DATA SEKOLAH (FAKTA UTAMA DARI DATABASE WEBSITE) ---\n"
                . $context
                . "\n--- AKHIR KONTEKS ---"
                . "\nGunakan informasi di atas sebagai acuan utama jawaban Anda.";
        }

        return $base;
    }

    /**
     * Membangun payload Gemini.
     */
    protected function buildGeminiContents(string $question, array $history = []): array
    {
        $contents = [];

        $recentHistory = array_slice($history, -6);
        foreach ($recentHistory as $turn) {
            $role = ($turn['role'] ?? 'user') === 'user' ? 'user' : 'model';
            $text = trim($turn['message'] ?? '');
            if ($text !== '') {
                $contents[] = [
                    'role' => $role,
                    'parts' => [
                        ['text' => $text],
                    ],
                ];
            }
        }

        $contents[] = [
            'role' => 'user',
            'parts' => [
                ['text' => $question],
            ],
        ];

        return $contents;
    }
}
