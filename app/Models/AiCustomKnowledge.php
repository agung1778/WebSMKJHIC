<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiCustomKnowledge extends Model
{
    use HasFactory;

    protected $table = 'ai_custom_knowledges';

    protected $fillable = [
        'question',
        'answer',
        'category',
        'keywords',
        'is_active',
        'confidence_boost',
        'created_by',
    ];

    protected $casts = [
        'keywords' => 'array',
        'is_active' => 'boolean',
        'confidence_boost' => 'float',
    ];

    protected static function booted(): void
    {
        static::saved(function () {
            try {
                app(\App\AI\Knowledge\KnowledgeIndexer::class)->rebuild(true);
            } catch (\Throwable) {
            }
        });

        static::deleted(function () {
            try {
                app(\App\AI\Knowledge\KnowledgeIndexer::class)->rebuild(true);
            } catch (\Throwable) {
            }
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function categories(): array
    {
        return [
            'ppdb' => 'PPDB & Biaya Masuk',
            'jurusan' => 'Jurusan & Kejuruan',
            'fasilitas' => 'Fasilitas & Sarana',
            'ekskul' => 'Ekstrakurikuler',
            'pimpinan' => 'Pimpinan & Guru',
            'akademik' => 'Akademik & Kurikulum',
            'umum' => 'Informasi Umum',
        ];
    }
}
