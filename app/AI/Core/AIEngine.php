<?php

namespace App\AI\Core;

use App\AI\Memory\ConversationMemory;
use App\AI\Support\AIConfig;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Orkestrator utama AI Engine (pipeline: question → intent → expansion
 * → search → relevance → context → answer → response).
 *
 * Seluruh operasi bersifat read-only terhadap database, lokal, dan tidak
 * memanggil layanan AI eksternal.
 */
class AIEngine
{
    public function __construct(
        protected QueryExpansion $expansion = new QueryExpansion(),
        protected SearchEngine $search = new SearchEngine(),
        protected RelevanceEngine $relevance = new RelevanceEngine(),
        protected IntentEngine $intent = new IntentEngine(),
        protected EntityExtractor $entities = new EntityExtractor(),
        protected ContextBuilder $context = new ContextBuilder(),
        protected AnswerGenerator $answer = new AnswerGenerator(),
        protected ResponseFormatter $formatter = new ResponseFormatter(),
        protected ConversationMemory $memory = new ConversationMemory(),
    ) {
    }

    /**
     * @param  array<string,mixed>  $options
     */
    public function chat(string $message, ?string $sessionId = null, array $options = []): array
    {
        $start = microtime(true);

        try {
            $sessionId = $sessionId ?: ConversationMemory::generateSessionId();
            $question = trim($message);

            if ($question === '') {
                return $this->formatter->error('Pertanyaan tidak boleh kosong.');
            }

            if (mb_strlen($question) > AIConfig::maxQuestionLength()) {
                $question = mb_substr($question, 0, AIConfig::maxQuestionLength());
            }

            $quotaIdentifier = $this->quotaIdentifier($sessionId, $options);
            if ($this->isQuotaExceeded($quotaIdentifier)) {
                return $this->formatter->direct(
                    'Maaf, jatah token pertanyaan Anda hari ini sudah habis. Silakan coba lagi besok.',
                    'quota_exceeded'
                );
            }

            // Ingat pertanyaan pengguna
            $this->memory->rememberUser($sessionId, $question);

            // 1. Intent & entities
            $intent = $this->intent->detect($question);

            // Sapaan/sosial tidak butuh retrieval: kembalikan jawaban baku
            // agar tidak ada sumber yang tidak relevan ikut terpakai.
            if ($this->intent->isConversational($intent)) {
                return $this->formatter->direct(
                    $this->intent->cannedReply($intent, $question),
                    $intent
                );
            }

            // Pertanyaan lanjutan yang bergantung konteks ("terus bagaimana?")
            // digabung dengan fokus percakapan sebelumnya. Bila pertanyaan
            // baru menyebut topik yang berbeda (mis. "itu di mana?" setelah
            // pertanyaan jurusan), topik baru itu yang menang agar tidak
            // membawa konteks lama ke kategori yang keliru.
            $context = $this->memory->getContext($sessionId);
            $isFollowUp = false;

            if ($context !== [] && $intent === 'general' && $this->looksLikeFollowUp($question, $context)) {
                // Hanya berlaku bila pertanyaan baru tidak membawa intent
                // sendiri; bila ada ("terus bagaimana mendaftarnya" → spmb)
                // topik baru itu yang menentukan, bukan sisa konteks lama.
                $question = trim($question . ' ' . implode(' ', $context['focus']));
                $isFollowUp = true;

                if (! empty($context['intent'])) {
                    $intent = (string) $context['intent'];
                }
            }

            $entities = $this->entities->extract($question);

            // 2. Query expansion
            $expanded = $this->expansion->expand($question, 10);

            // Deteksi ulang intent pada bentuk yang sudah dinormalisasi bila
            // hasil pertama umum (mis. typo "extracurricularnya" ->
            // "ekstrakurikuler" yang memakai ejaan Indonesia).
            if ($intent === 'general' && $expanded !== []) {
                $refined = $this->intent->detect(implode(' ', $expanded));

                if ($refined !== 'general') {
                    $intent = $refined;
                }
            }

            // Kategori yang cocok dengan intent diberi bonus agar pertanyaan
            // dengan token umum (mis. "dimana sekolah") tetap relevan.
            $intentCategories = $this->intent->categoriesFor($intent);
            $categoryBoost = $intentCategories === [] ? 0.0 : 0.22;

            $queryTokens = array_values(array_unique(\App\AI\NLP\Tokenizer::tokensForSearch($question)));

            // Pertanyaan yang seluruh tokennya stopword ("itu di mana",
            // "lalu bagaimana") tidak punya sinyal retrieval. Dalam kasus ini
            // intent adalah satu-satunya petunjuk, sehingga label kategori
            // dipakai sebagai token pengganti agar retrieval tetap mungkin.
            $intentDriven = false;

            if ($queryTokens === [] && $intentCategories !== []) {
                $queryTokens = $this->tokensFromCategories($intentCategories);
                $intentDriven = true;
            }

            // Cakupan: pertanyaan harus menyentuh domain sekolah. Tanpa gate ini
            // query umum ("kursi kantor", "berapa 1+1") bisa mendapat skor
            // dari dokumen yang kebetulan memuat kata tersebut. Mode intentDriven
            // sudah lolos karena sinyalnya datang dari intent, bukan dari teks.
            if (! $intentDriven && ! $this->withinScope($question, $intent, $entities, $expanded)) {
                return $this->formatter->direct(
                    'Maaf, pertanyaan tersebut di luar pemahaman website ini. Silakan tanyakan informasi yang berkaitan dengan SMK Amaliah, seperti jurusan, pendaftaran, fasilitas, kegiatan, atau informasi sekolah lainnya.',
                    'out_of_scope'
                );
            }

            // 3. Search
            $searchResults = $this->search->search($question, $expanded, AIConfig::maxResults());

            // 4. Relevance

            $maxSearchScore = 0.0;

            foreach ($searchResults as $item) {
                $maxSearchScore = max($maxSearchScore, (float) $item['score']);
            }

            $evaluated = [];

            foreach ($searchResults as $item) {
                $result = $this->relevance->evaluate(
                    $item['knowledge'],
                    $item['score'],
                    $queryTokens,
                    $expanded,
                    $maxSearchScore
                );

                if ($categoryBoost > 0.0 && in_array($item['knowledge']->category, $intentCategories, true)) {
                    $result['score'] = round(min(1.0, $result['score'] + $categoryBoost), 6);
                    $result['confidence'] = round(min(1.0, $result['confidence'] + ($categoryBoost * 0.5)), 6);
                    $result['breakdown']['intent_category'] = $categoryBoost;
                }

                // Berikan booster kuat untuk dokumen rangkuman bila cocok dengan intent daftar/umum
                $titleLower = mb_strtolower((string) $item['knowledge']->title);
                $isSummary = false;
                if ($intent === 'major_list' && (str_contains($titleLower, 'semua jurusan') || str_contains($titleLower, 'daftar semua jurusan'))) {
                    $isSummary = true;
                } elseif ($intent === 'extracurricular' && (str_contains($titleLower, 'daftar ekstrakurikuler') || str_contains($titleLower, 'semua ekstrakurikuler'))) {
                    $isSummary = true;
                } elseif ($intent === 'leader' && (str_contains($titleLower, 'pimpinan dan kepala') || str_contains($titleLower, 'kepala sekolah'))) {
                    $isSummary = true;
                } elseif ($intent === 'fee' && (str_contains($titleLower, 'biaya pendaftaran') || str_contains($titleLower, 'spp'))) {
                    $isSummary = true;
                }

                if ($isSummary) {
                    $result['score'] = 1.0;
                    $result['confidence'] = max($result['confidence'], 0.95);
                    $result['breakdown']['summary_boost'] = 0.45;
                }

                $evaluated[] = $result;
            }

            // 5. Dorong kandidat dari kategori intent agar tetap ikut penilaian
            // meski tidak muncul di hasil search keyword.
            if ($intentCategories !== []) {
                $existingIds = array_map(
                    static fn (array $e): int => $e['knowledge']->id,
                    $evaluated
                );

                // Tarik dokumen ringkasan khusus sesuai intent bila belum ada di evaluated
                $targetedTitles = match ($intent) {
                    'major_list' => ['%Semua Jurusan%'],
                    'extracurricular' => ['%Daftar Ekstrakurikuler%'],
                    'leader' => ['%Pimpinan dan Kepala Sekolah%', '%Kepala Sekolah SMK Amaliah 1%', '%Kepala Sekolah SMK Amaliah 2%'],
                    'fee' => ['%Biaya Pendaftaran, SPP%'],
                    default => [],
                };

                foreach ($targetedTitles as $pattern) {
                    $targeted = \App\Models\AiKnowledge::where('title', 'like', $pattern)
                        ->whereNotIn('id', $existingIds)
                        ->first();
                    if ($targeted) {
                        $res = $this->relevance->evaluate($targeted, 1.0, $queryTokens, $expanded, $maxSearchScore);
                        $res['score'] = 1.0;
                        $res['confidence'] = 0.96;
                        $res['breakdown']['targeted_intent'] = 1.0;
                        $evaluated[] = $res;
                        $existingIds[] = $targeted->id;
                    }
                }

                $boosted = \App\Models\AiKnowledge::whereIn('category', $intentCategories)
                    ->whereNotIn('id', $existingIds)
                    ->limit(4)
                    ->get();

                foreach ($boosted as $knowledge) {
                    $result = $this->relevance->evaluate($knowledge, 0.0, $queryTokens, $expanded, $maxSearchScore);

                    if ($intentDriven) {
                        // Tidak ada sinyal tekstual sama sekali, jadi dokumen
                        // dari kategori intent adalah jawaban terbaik yang ada.
                        // Skor dasar moderat dipakai agar tidak dianggap
                        // "tidak yakin" maupun terlalu jauh di atas jawaban
                        // yang benar-benar berbasis keyword.
                        $result['score'] = round(max($result['score'], 0.55), 6);
                        $result['confidence'] = round(max($result['confidence'], 0.5), 6);
                        $result['breakdown']['intent_driven'] = 0.55;
                    }

                    $result['score'] = round(min(1.0, $result['score'] + $categoryBoost), 6);
                    $result['confidence'] = round(min(1.0, $result['confidence'] + ($categoryBoost * 0.4)), 6);
                    $result['breakdown']['intent_category'] = $categoryBoost;
                    $evaluated[] = $result;
                }
            }

            // Dokumen custom_qa resmi yang diinput oleh admin diprioritaskan
            foreach ($evaluated as &$ev) {
                if (($ev['knowledge']->metadata['type'] ?? '') === 'custom_qa') {
                    $boostMultiplier = (float) ($ev['knowledge']->metadata['boost'] ?? 1.25);
                    $ev['score'] = round(min(1.0, $ev['score'] * $boostMultiplier), 6);
                    $ev['confidence'] = round(min(1.0, $ev['confidence'] * $boostMultiplier), 6);
                }
            }
            unset($ev);

            // 5. Urutkan berdasarkan score desc, lalu confidence desc bila tie
            usort($evaluated, static function ($a, $b): int {
                if ($b['score'] !== $a['score']) {
                    return $b['score'] <=> $a['score'];
                }
                return $b['confidence'] <=> $a['confidence'];
            });

            // 6. Context & sources
            $topScore = $evaluated !== [] ? (float) $evaluated[0]['score'] : 0.0;
            $topConfidence = $evaluated !== [] ? (float) $evaluated[0]['confidence'] : 0.0;

            $ctx = $this->context->build($evaluated);

            // 7. Answer (RAG synthesis with Gemini LLM or local fallback)
            $history = $this->memory->getHistory($sessionId, 6);
            $answer = $this->answer->generate(
                $question,
                $intent,
                $ctx['context'],
                $ctx['sources'],
                $topConfidence,
                $topScore,
                $history
            );
            $engineType = method_exists($this->answer, 'engineUsed') ? $this->answer->engineUsed() : 'ai-engine';
            $this->recordTokenUsage($quotaIdentifier, $this->answer->lastUsage());

            // 8. Response
            $duration = (microtime(true) - $start) * 1000;

            $meta = [
                'session_id' => $sessionId,
                'engine' => $engineType,
                'expanded_terms' => $expanded,
                'entities' => $entities,
                'evaluated_count' => count($evaluated),
                'duration_ms' => round($duration, 2),
                'mode' => AIConfig::mode(),
            ];

            if (AIConfig::isDebug()) {
                $meta['evaluated'] = array_slice(array_map(static fn ($e) => [
                    'category' => $e['knowledge']->category,
                    'title' => $e['knowledge']->title,
                    'score' => $e['score'],
                    'confidence' => $e['confidence'],
                    'support' => $e['support'],
                ], $evaluated), 0, 5);
            }

            $response = $this->formatter->format(
                true,
                $answer,
                $intent,
                $topConfidence,
                $topScore,
                $ctx['sources'],
                $meta
            );

            // Ingat jawaban asisten
            $this->memory->rememberAssistant($sessionId, $answer, $meta);

            // Simpan pointer percakapan untuk pertanyaan lanjutan.
            $this->memory->rememberContext($sessionId, [
                'intent' => $intent,
                'focus' => array_values(array_filter(array_merge(
                    $entities['majors'] ?? [],
                    $entities['teachers'] ?? [],
                    $entities['extracurriculars'] ?? [],
                    $entities['subjects'] ?? [],
                    array_slice($expanded, 0, 3),
                ))),
                'titles' => array_map(
                    static fn (array $s): string => (string) $s['title'],
                    array_slice($ctx['sources'], 0, 3)
                ),
                'question' => $question,
            ]);

            // Logging pencarian
            $this->memory->logSearch([
                'question' => $question,
                'intent' => $intent,
                'entities' => $entities,
                'expanded_terms' => $expanded,
                'method' => $isFollowUp ? 'hybrid+followup' : 'hybrid',
                'result_count' => count($ctx['sources']),
                'top_score' => $topScore,
                'duration_ms' => round($duration, 2),
            ]);

            // Pencatatan pembelajaran mandiri AI (Self-Learning Log)
            $this->recordLearningLog($question, $response, $intent, $topConfidence, $sessionId, $meta, $ctx['context'] ?? '');

            return $response;
        } catch (Throwable $e) {
            // During local debugging the log channel may be unavailable, so the
            // exception is surfaced via stderr when explicitly requested.
            if (getenv('AI_ENGINE_DEBUG')) {
                fwrite(STDERR, get_class($e) . ': ' . $e->getMessage() . "\n"
                    . $e->getFile() . ':' . $e->getLine() . "\n"
                    . $e->getTraceAsString() . "\n");
            }

            Log::error('AI Engine error: ' . $e->getMessage(), ['exception' => $e]);

            return $this->formatter->error();
        }
    }

    public function ask(string $question, ?string $sessionId = null): array
    {
        return $this->chat($question, $sessionId);
    }

    /**
     * Deteksi pertanyaan lanjutan yang hanya bermakna bersama konteks
     * percakapan sebelumnya.
     *
     * @param  array<string,mixed>  $context
     */
    /**
     * Token pengganti dari nama kategori intent.
     *
     * Dipakai ketika pertanyaan hanya comprised dari kata umum/stopword
     * sehingga tidak ada sinyal retrieval lain.
     *
     * @param  array<int,string>  $categories
     * @return array<int,string>
     */
    protected function tokensFromCategories(array $categories): array
    {
        $tokens = [];

        foreach ($categories as $category) {
            foreach (\App\AI\NLP\Tokenizer::tokensForSearch(str_replace('_', ' ', (string) $category)) as $token) {
                if (! in_array($token, $tokens, true)) {
                    $tokens[] = $token;
                }
            }
        }

        return $tokens;
    }

    /**
     * @param  array<string,mixed>  $context
     */
    protected function looksLikeFollowUp(string $question, array $context): bool
    {
        $text = mb_strtolower(trim($question));

        if ($text === '' || mb_strlen($text) > 90) {
            return false;
        }

        foreach (self::REFERENTIAL_TERMS as $term) {
            if (str_contains($text, $term)) {
                return true;
            }
        }

        // Pertanyaan sangat pendek (1-2 kata) tanpa topik sendiri dianggap lanjutan.
        // Batas ini sengaja ketat: pertanyaan bertiga kata atau lebih dianggap
        // topik baru agar konteks lama tidak ikut tercampur ("harga iphone terbaru").
        $meaningful = array_filter(
            preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [],
            static fn (string $w): bool => mb_strlen($w) > 2
        );

        return count($meaningful) <= 2;
    }

    /**
     * Kata penunjuk yang bergantung pada percakapan sebelumnya.
     *
     * @var array<int,string>
     */
    protected const REFERENTIAL_TERMS = [
        'itu', 'ini', 'tersebut', 'terus', 'lanjutan', 'lagi',
        'juga', 'sama', 'selain itu', 'kemudian', 'bagaimana', 'berapa',
    ];

    /**
     * Gate cakupan: menyaring pertanyaan yang sama sekali tidak berhubungan
     * dengan domain sekolah sebelum pencarian dijalankan.
     *
     * Lolos bila salah satu kondisi terpenuhi:
     * - intent terdeteksi dan bukan umum, atau
     * - pertanyaan mengandung token domain sekolah, atau
     * - pertanyaan mengandung entity yang dikenal (mis. nama jurusan).
     *
     * @param  array<string,mixed>  $entities
     * @param  array<int,string>  $expanded
     */
    protected function withinScope(string $question, string $intent, array $entities, array $expanded): bool
    {
        if ($intent !== 'general' && $intent !== '') {
            return true;
        }

        $text = mb_strtolower($question . ' ' . implode(' ', $expanded));

        foreach (self::SCOPE_PHRASES as $term) {
            if (str_contains($text, $term)) {
                return true;
            }
        }

        // Istilah pendek/singkat dicek pada batas kata supaya "ipa" tidak
        // ikut cocok di dalam kata lain.
        foreach (self::SCOPE_WORDS as $word) {
            if (preg_match('/(?<![\p{L}\p{N}])' . preg_quote($word, '/') . '(?![\p{L}\p{N}])/u', $text)) {
                return true;
            }
        }

        // Entity yang benar-benar dikenal (nama jurusan, guru, lokasi).
        foreach (['majors', 'teachers', 'subjects', 'extracurriculars', 'locations'] as $bucket) {
            foreach ((array) ($entities[$bucket] ?? []) as $value) {
                if (is_string($value) && trim($value) !== '') {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Frasa khas konteks sekolah; dicek dengan pencocokan substring.
     *
     * @var array<int,string>
     */
    protected const SCOPE_PHRASES = [
        'sekolah', 'amaliah', 'siswa', 'murid', 'guru', 'mengajar',
        'jurusan', 'spmb', 'ppdb', 'pendaftaran', 'daftar',
        'fasilitas', 'ruang kelas', 'perpustakaan', 'laboratorium',
        'kantin', 'lapangan', 'ekstrakurikuler', 'pramuka',
        'kegiatan', 'berita', 'pengumuman', 'acara',
        'prestasi', 'mitra', 'kerjasama', 'program sekolah',
        'alamat', 'lokasi', 'kontak', 'telepon', 'whatsapp', 'email',
        'instagram', 'facebook', 'youtube', 'visi', 'misi', 'yayasan',
        'profil', 'sejarah', 'statistik', 'jumlah', 'mata pelajaran', 'nilai',
        'kurikulum', 'wali kelas', 'kapro', 'kepala sekolah', 'alumni',
        'testimoni', 'beasiswa', 'rekrutmen', 'smk', 'biaya', 'spp',
        'uang gedung', 'uang pangkal', 'biaya pendaftaran', 'uang sekolah',
        'kepsek', 'pimpinan',
    ];

    /**
     * Kata singkat khas sekolah; dicek pada batas kata.
     *
     * @var array<int,string>
     */
    protected const SCOPE_WORDS = [
        'lab', 'ekskul', 'paskibra', 'osis', 'rohis', 'juara', 'lomba',
        'prodi', 'smk', 'spp', 'waka', 'kepsek',
    ];

    /**
     * Catat interaksi ke log pembelajaran mandiri AI.
     */
    protected function recordLearningLog(
        string $question,
        array $response,
        string $intent,
        float $confidence,
        ?string $sessionId,
        array $meta,
        array|string $context = ''
    ): void {
        try {
            if (! \Illuminate\Support\Facades\Schema::hasTable('ai_learning_logs')) {
                return;
            }

            $trimmed = trim($question);
            if ($trimmed === '' || in_array($intent, ['greeting', 'thanks', 'bye'], true)) {
                return;
            }

            $normalized = \App\AI\NLP\Normalizer::normalizePhrase($trimmed);
            $answered = (bool) ($response['answered'] ?? false);
            $answer = (string) ($response['answer'] ?? '');

            $log = \App\Models\AiLearningLog::where('question', $trimmed)
                ->orWhere('normalized_question', $normalized)
                ->first();

            if ($log) {
                $log->increment('frequency');
                $log->update([
                    'given_answer' => $answer ?: $log->given_answer,
                    'confidence'   => max($log->confidence, $confidence),
                    'answered'     => $answered ? true : $log->answered,
                    'intent'       => $intent !== 'general' ? $intent : $log->intent,
                    'session_id'   => $sessionId ?? $log->session_id,
                    'user_ip'      => $meta['ip'] ?? $log->user_ip,
                ]);
            } else {
                $log = \App\Models\AiLearningLog::create([
                    'question'            => $trimmed,
                    'normalized_question' => $normalized,
                    'given_answer'        => $answer,
                    'intent'              => $intent,
                    'confidence'          => $confidence,
                    'answered'            => $answered,
                    'frequency'           => 1,
                    'status'              => 'pending',
                    'session_id'          => $sessionId,
                    'user_ip'             => $meta['ip'] ?? null,
                ]);
            }

            // Auto-learning: Jika opsi auto_learn aktif, dan jawaban dihasilkan oleh model LLM (Gemini/Groq)
            // dengan keyakinan sangat tinggi (> 0.85) pada intent spesifik sekolah, simpan sebagai pengetahuan permanen.
            $setting = \App\Models\AiSetting::current();
            $engineType = $response['meta']['engine'] ?? ($response['engine'] ?? '');
            $isLLM = in_array($engineType, ['gemini', 'groq'], true);

            if ($setting && $setting->auto_learn_enabled && $isLLM && $answered && $confidence >= 0.85 && $intent !== 'general' && $intent !== 'out_of_scope') {
                $exists = \App\Models\AiCustomKnowledge::where('question', $trimmed)->exists();
                if (! $exists && mb_strlen($answer) > 20) {
                    $category = in_array($intent, ['ppdb', 'jurusan', 'fasilitas', 'ekskul', 'pimpinan', 'akademik'], true)
                        ? $intent
                        : 'umum';

                    $qa = \App\Models\AiCustomKnowledge::create([
                        'question'         => $trimmed,
                        'answer'           => $answer,
                        'category'         => $category,
                        'keywords'         => array_values(array_unique(\App\AI\NLP\Tokenizer::tokensForSearch($trimmed))),
                        'is_active'        => true,
                        'confidence_boost' => 1.15,
                    ]);

                    $log->update([
                        'status'               => 'approved',
                        'learned_knowledge_id' => $qa->id,
                        'suggested_answer'     => $answer,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Logging failure should not disrupt the chatbot response.
        }
    }

    /**
     * @param  array<string,mixed>  $options
     */
    protected function quotaIdentifier(string $sessionId, array $options = []): string
    {
        $id = trim($sessionId);
        if ($id === '') {
            $ip = (string) ($options['ip'] ?? 'unknown');
            $ua = (string) ($options['user_agent'] ?? 'unknown');
            $id = 'ip_' . sha1($ip . '|' . $ua);
        }

        return $id;
    }

    protected function isQuotaExceeded(string $identifier): bool
    {
        if (! (bool) config('ai.quota.enabled', true)) {
            return false;
        }

        $limit = (int) config('ai.quota.daily_tokens', 5000);
        if ($limit <= 0) {
            return false;
        }

        return $this->usedTokensToday($identifier) >= $limit;
    }

    protected function usedTokensToday(string $identifier): int
    {
        $key = $this->quotaCacheKey($identifier);

        return (int) Cache::get($key, 0);
    }

    /**
     * @param  array{prompt_tokens?:int,completion_tokens?:int,total_tokens?:int}  $usage
     */
    protected function recordTokenUsage(string $identifier, array $usage): void
    {
        if (! (bool) config('ai.quota.enabled', true)) {
            return;
        }

        $total = (int) ($usage['total_tokens'] ?? 0);
        if ($total <= 0) {
            return;
        }

        $key = $this->quotaCacheKey($identifier);
        $ttl = now()->copy()->endOfDay();

        if (! Cache::has($key)) {
            Cache::put($key, 0, $ttl);
        }

        Cache::increment($key, $total);
    }

    protected function quotaCacheKey(string $identifier): string
    {
        $date = now()->toDateString();

        return 'ai:quota:' . $date . ':' . sha1($identifier);
    }
}