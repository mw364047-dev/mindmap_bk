<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PracticeQuestion extends Model
{
    protected $fillable = [
        'topic_id', 'tipe', 'pertanyaan', 'opsi', 'kunci_jawaban', 'penjelasan', 'urutan',
    ];

    protected $casts = [
        'opsi' => 'array',
        'kunci_jawaban' => 'array',
        'urutan' => 'integer',
    ];

    public function topic(): BelongsTo
    {
        return $this->belongsTo(PracticeTopic::class, 'topic_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(PracticeAnswer::class, 'question_id');
    }
}
