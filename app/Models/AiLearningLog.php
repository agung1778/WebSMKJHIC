<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiLearningLog extends Model
{
    use HasFactory;

    protected $table = 'ai_learning_logs';

    protected $fillable = [
        'question',
        'normalized_question',
        'given_answer',
        'suggested_answer',
        'intent',
        'confidence',
        'answered',
        'frequency',
        'status',
        'learned_knowledge_id',
        'session_id',
        'user_ip',
    ];

    protected $casts = [
        'confidence' => 'float',
        'answered' => 'boolean',
        'frequency' => 'integer',
    ];

    public function learnedKnowledge(): BelongsTo
    {
        return $this->belongsTo(AiCustomKnowledge::class, 'learned_knowledge_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function scopeNeedsAttention(Builder $query): Builder
    {
        return $query->where(function ($q) {
            $q->where('answered', false)
              ->orWhere('confidence', '<', 0.65);
        })->where('status', 'pending');
    }
}
