<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Badge extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'kode_lencana', 'diperoleh_at'];

    protected $casts = ['diperoleh_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
