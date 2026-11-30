<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Material extends Model
{
    protected $fillable = ['judul', 'isi', 'urutan', 'tipe', 'dibuat_oleh', 'aktif'];

    protected $casts = ['urutan' => 'integer', 'aktif' => 'boolean'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
