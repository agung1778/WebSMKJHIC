<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiSetting extends Model
{
    use HasFactory;

    protected $table = 'ai_settings';

    protected $fillable = [
        'provider',
        'api_key',
        'model',
        'is_enabled',
        'auto_learn_enabled',
        'temperature',
        'max_tokens',
        'system_prompt',
        'disclaimer',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'auto_learn_enabled' => 'boolean',
        'temperature' => 'float',
        'max_tokens' => 'integer',
    ];

    /**
     * Dapatkan setting AI saat ini (singleton record).
     */
    public static function current(): self
    {
        $setting = static::first();

        if (! $setting) {
            $setting = static::create([
                'provider' => config('ai.llm.driver', 'gemini'),
                'api_key' => config('ai.llm.api_key', ''),
                'model' => config('ai.llm.model', 'gemini-1.5-flash'),
                'is_enabled' => (bool) config('ai.llm.enabled', true),
                'auto_learn_enabled' => true,
                'temperature' => (float) config('ai.llm.temperature', 0.4),
                'max_tokens' => (int) config('ai.llm.max_tokens', 800),
                'system_prompt' => config('ai.llm.system_prompt'),
                'disclaimer' => config('ai.disclaimer'),
            ]);
        }

        return $setting;
    }

    /**
     * Daftar provider AI gratisan yang didukung.
     */
    public static function availableProviders(): array
    {
        return [
            'gemini' => [
                'name' => 'Google Gemini (Gratis / Free Tier)',
                'badge' => 'Google AI Studio',
                'description' => 'Gratis 15 permintaan/menit selamanya tanpa kartu kredit melalui aistudio.google.com.',
                'default_model' => 'gemini-1.5-flash',
                'models' => [
                    'gemini-1.5-flash' => 'Gemini 1.5 Flash (Cepat & Cerdas - Rekomendasi)',
                    'gemini-2.0-flash' => 'Gemini 2.0 Flash (Generasi Terbaru)',
                    'gemini-1.5-pro' => 'Gemini 1.5 Pro (Penalaran Kompleks)',
                ],
                'api_url_help' => 'https://aistudio.google.com/app/apikey',
            ],
            'groq' => [
                'name' => 'Groq Cloud (Gratis / Ultra Fast Llama)',
                'badge' => 'Groq LPU',
                'description' => 'Inference AI super cepat dan gratis dengan model open-weights dari Meta (Llama 3.3).',
                'default_model' => 'llama-3.3-70b-versatile',
                'models' => [
                    'llama-3.3-70b-versatile' => 'Llama 3.3 70B Versatile (Sangat Pintar & Cepat)',
                    'llama-3.1-8b-instant' => 'Llama 3.1 8B Instant (Ultra Cepat)',
                    'gemma2-9b-it' => 'Gemma 2 9B IT (Google Open Weights)',
                ],
                'api_url_help' => 'https://console.groq.com/keys',
            ],
            'local' => [
                'name' => 'Mesin AI Lokal (Offline / 100% Mandiri)',
                'badge' => 'Tanpa API Key',
                'description' => 'Menggunakan retrieval sistem RAG & BM25 lokal bawaan tanpa memerlukan koneksi internet / API eksternal.',
                'default_model' => 'local-rag',
                'models' => [
                    'local-rag' => 'Local Keyword & Semantic Extractive',
                ],
                'api_url_help' => null,
            ],
        ];
    }
}
