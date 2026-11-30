<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SusSetting extends Model
{
    protected $fillable = ['id', 'batas_pengisian_at', 'diubah_oleh'];

    protected $casts = [
        'batas_pengisian_at' => 'datetime',
    ];

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diubah_oleh');
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1]);
    }
}
