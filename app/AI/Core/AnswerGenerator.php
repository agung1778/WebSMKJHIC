<?php

namespace App\AI\Core;

use App\AI\LLM\GeminiClient;
use App\AI\NLP\Similarity;
use App\AI\Support\AIConfig;
use Illuminate\Support\Str;

/**
 * Generator jawaban berbasis konteks (extractive + template ringan + LLM RAG).
 *
 * Menggunakan Google Gemini API jika aktif & terkonfigurasi.
 * Jika LLM offline/habis kuota/tidak aktif, otomatis fallback ke jawaban lokal.
 */
class AnswerGenerator
{
    protected GeminiClient $gemini;
    protected string $engineUsed = 'ai-engine';

    public function __construct(?GeminiClient $gemini = null)
    {
        $this->gemini = $gemini ?: new GeminiClient();
    }

    public function engineUsed(): string
    {
        return $this->engineUsed;
    }

    /**
     * @return array{prompt_tokens:int,completion_tokens:int,total_tokens:int}
     */
    public function lastUsage(): array
    {
        return $this->gemini->lastUsage();
    }

    protected array $greetingReplies = [
        'Halo! Saya asisten informasi SMK Amaliah. Ada yang bisa saya bantu terkait sekolah, jurusan, pendaftaran, atau fasilitas?',
        'Hai! Bisa saya bantu mencari informasi tentang SMK Amaliah?',
        'Assalamu’alaikum! Ada yang ingin Anda tanyakan seputar SMK Amaliah?',
    ];

    protected array $thanksReplies = [
        'Sama-sama! Senang bisa membantu.',
        'Terima kasih kembali. Jika ada pertanyaan lain, jangan ragu untuk bertanya.',
    ];

    protected array $byeReplies = [
        'Sampai jumpa! Semoga bermanfaat.',
        'Dadah! Jika ada pertanyaan lain, saya siap membantu kapan saja.',
    ];

    /** @param  array<int,array{title:string,url:?string,category:string,score:float,confidence:float}>  $sources */
    public function generate(
        string $question,
        string $intent,
        string $context,
        array $sources,
        float $topConfidence,
        float $topScore,
        array $history = []
    ): string {
        $this->engineUsed = 'ai-engine';

        // 1. Sapaan/terima kasih/pamitan tetap dijawab langsung agar instan & hemat kuota
        if ($intent === 'greeting') {
            return $this->greetingReplies[array_rand($this->greetingReplies)];
        }

        if ($intent === 'thanks') {
            return $this->thanksReplies[array_rand($this->thanksReplies)];
        }

        if ($intent === 'bye') {
            return $this->byeReplies[array_rand($this->byeReplies)];
        }

        // 2. Gunakan LLM jika tersedia. Untuk pertanyaan seputar SMK Amaliah,
        //    izinkan LLM menjawab dengan konteks yang ada (meski terbatas) agar
        //    pertanyaan tetap terjawab. LLM dibatasi oleh system prompt + konteks RAG.
        $hasContext = $context !== '' || $sources !== [];

        if ($this->gemini->isAvailable()) {
            $llmReply = $this->gemini->generate($question, $context, $history);
            if (! empty($llmReply)) {
                $this->engineUsed = $this->gemini->provider() === 'groq' ? 'groq' : 'gemini';
                return $llmReply;
            }
        }

        // 3. Fallback lokal (extractive) jika LLM tidak aktif / gagal memproses.
        if ($hasContext) {
            $answer = $this->buildFromContext($question, $context, $intent, $sources);
            if ($answer !== '') {
                return trim($answer);
            }
        }

        // 4. Jika benar-benar tidak ada data relevan dan LLM tidak tersedia.
        return 'Maaf, saya belum menemukan informasi yang cukup di data website ini. Silakan tanyakan dengan lebih spesifik seputar SMK Amaliah, seperti jurusan, pendaftaran, fasilitas, kegiatan, atau kontak sekolah.';
    }

    /**
     * Pemecah kalimat yang aman terhadap singkatan Bahasa Indonesia.
     *
     * @return array<int,string>
     */
    protected function splitSentences(string $text): array
    {
        $protected = (string) preg_replace_callback(
            '/\b(Jl|No|Rt|Rw|Kp|Kec|Kab|Prov|dsb|dll|utsb|pt|_cv|tb|SE|S\.Pd|M\.Pd|S\.Kom|M\.Kom|Gr|Ir|Dr|Drs)\./iu',
            static fn (array $m): string => str_replace('.', "\u{2024}", $m[0]),
            $text
        );

        $parts = preg_split('/(?<=[.!?])\s+/u', $protected) ?: [];
        $out = [];

        foreach ($parts as $part) {
            $out[] = trim(str_replace("\u{2024}", '.', $part));
        }

        return $out;
    }

    /**
     * Menyusun jawaban dari konteks dokumen dengan mempertahankan struktur dan kejelasan informasi.
     */
    protected function buildFromContext(string $question, string $context, string $intent = 'general', array $sources = []): string
    {
        $rawBlocks = preg_split('/\R*---\R*/u', $context, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($rawBlocks === []) {
            return '';
        }

        $cleanedBlocks = [];
        foreach ($rawBlocks as $b) {
            $clean = (string) preg_replace('/^\[[A-Z_]+\]\s*/u', '', trim($b));
            if ($clean !== '') {
                $cleanedBlocks[] = $clean;
            }
        }

        if ($cleanedBlocks === []) {
            return '';
        }

        // 1. Prioritaskan blok yang paling relevan dengan intent khusus:
        if ($intent === 'major_list') {
            foreach ($cleanedBlocks as $block) {
                if (stripos($block, 'SMK Amaliah 1') !== false && stripos($block, 'SMK Amaliah 2') !== false) {
                    return $this->formatStructuredBlock($block);
                }
            }
        }

        if ($intent === 'leader') {
            $qLower = mb_strtolower($question);
            if (str_contains($qLower, 'amaliah 1') || str_contains($qLower, 'smk 1') || str_contains($qLower, 'smk1')) {
                foreach ($cleanedBlocks as $block) {
                    if (stripos($block, 'Kepala Sekolah SMK Amaliah 1 -') !== false || stripos($block, 'Kepala Sekolah SMK Amaliah 1:') !== false) {
                        return $this->formatStructuredBlock($block);
                    }
                }
            }

            if (str_contains($qLower, 'amaliah 2') || str_contains($qLower, 'smk 2') || str_contains($qLower, 'smk2')) {
                foreach ($cleanedBlocks as $block) {
                    if (stripos($block, 'Kepala Sekolah SMK Amaliah 2 -') !== false || stripos($block, 'Kepala Sekolah SMK Amaliah 2:') !== false) {
                        return $this->formatStructuredBlock($block);
                    }
                }
            }

            foreach ($cleanedBlocks as $block) {
                if (stripos($block, 'Pimpinan dan Kepala Sekolah') !== false) {
                    return $this->formatStructuredBlock($block);
                }
            }
        }

        if ($intent === 'spmb') {
            $spmbParts = [];
            foreach ($cleanedBlocks as $block) {
                if (stripos($block, 'Penerimaan murid baru') !== false || stripos($block, 'Detail Pendaftaran') !== false || stripos($block, 'Gelombang') !== false) {
                    $spmbParts[] = $block;
                }
            }
            if ($spmbParts !== []) {
                return $this->formatStructuredBlock(implode("\n", array_unique($spmbParts)));
            }
        }

        if ($intent === 'fee') {
            foreach ($cleanedBlocks as $block) {
                if (stripos($block, 'Biaya Pendaftaran') !== false || stripos($block, 'SPP') !== false) {
                    return $this->formatStructuredBlock($block);
                }
            }
        }

        if ($intent === 'extracurricular') {
            foreach ($cleanedBlocks as $block) {
                if (stripos($block, 'Daftar Ekstrakurikuler') !== false) {
                    return $this->formatStructuredBlock($block);
                }
            }
        }

        if ($intent === 'location' || $intent === 'contact') {
            foreach ($cleanedBlocks as $block) {
                if (stripos($block, 'Kontak') !== false || stripos($block, 'Alamat') !== false || stripos($block, 'WhatsApp') !== false) {
                    return $this->formatStructuredBlock($block);
                }
            }
        }

        // 2. Jika blok teratas memiliki struktur poin/baris yang rapi (misal profil, kontak, guru, fasilitas), gunakan blok teratas secara utuh
        $firstBlock = $cleanedBlocks[0];

        // Jika blok teratas berisi multi-line info (seperti Nama Guru, Jabatan, Mapel), rapikan barisnya:
        if (substr_count($firstBlock, "\n") >= 1 && mb_strlen($firstBlock) <= 600) {
            return $this->formatStructuredBlock($firstBlock);
        }

        // 3. Fallback: Ekstraksi kalimat terbaik dari beberapa blok pertama
        $sentences = [];
        foreach ($cleanedBlocks as $block) {
            $parts = $this->splitSentences($block);
            foreach ($parts as $part) {
                $part = trim($part);
                if ($part === '' || mb_strlen($part) <= 10) {
                    continue;
                }
                $sentences[] = $part;
            }
        }

        if ($sentences === []) {
            return $this->formatStructuredBlock($firstBlock);
        }

        // Deduplikasi kalimat yang mirip
        $unique = [];
        foreach ($sentences as $sentence) {
            $isDuplicate = false;
            foreach ($unique as $kept) {
                if (Similarity::ratio($kept, $sentence) >= 0.80) {
                    $isDuplicate = true;
                    break;
                }
            }
            if (! $isDuplicate) {
                $unique[] = $sentence;
            }
        }

        // Ambil hingga 3 kalimat terpenting
        $picked = array_slice($unique, 0, 3);
        $result = trim(implode(' ', $picked));

        return $result;
    }

    /**
     * Merapikan blok teks berbaris atau berpoin agar terbaca indah.
     */
    protected function formatStructuredBlock(string $block): string
    {
        // Pisahkan bullet points atau nomor urut ke baris baru jika tergabung
        $block = (string) preg_replace('/(?<=[.!?:\n])\s+(?=[-•*]|\d+\.\s+)/u', "\n", $block);

        $lines = preg_split('/\R+/u', trim($block)) ?: [];
        $out = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $out[] = $line;
        }

        return implode("\n", $out);
    }
}