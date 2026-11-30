<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PracticeTopic extends Model
{
    protected $fillable = ['judul', 'teks_materi', 'tingkat', 'pembuat_id', 'aktif'];

    protected $casts = ['tingkat' => 'integer', 'aktif' => 'boolean'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembuat_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(PracticeQuestion::class, 'topic_id')->orderBy('urutan');
    }

    public function mindmaps(): HasMany
    {
        return $this->hasMany(Mindmap::class, 'topic_id');
    }
}
