<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherComment extends Model
{
    protected $fillable = ['mindmap_id', 'guru_id', 'komentar'];

    public function mindmap(): BelongsTo
    {
        return $this->belongsTo(Mindmap::class, 'mindmap_id');
    }

    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }
}
