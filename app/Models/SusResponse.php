<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SusResponse extends Model
{
    protected $fillable = [
        'user_id', 'q1', 'q2', 'q3', 'q4', 'q5', 'q6', 'q7', 'q8', 'q9', 'q10', 'skor_total',
    ];

    protected $casts = [
        'q1' => 'integer', 'q2' => 'integer', 'q3' => 'integer', 'q4' => 'integer',
        'q5' => 'integer', 'q6' => 'integer', 'q7' => 'integer', 'q8' => 'integer',
        'q9' => 'integer', 'q10' => 'integer', 'skor_total' => 'decimal:1',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
