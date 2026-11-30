<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Progress extends Model
{
    public $timestamps = false;

    protected $table = 'progress';

    protected $fillable = ['user_id', 'langkah', 'selesai_at'];

    protected $casts = ['selesai_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
