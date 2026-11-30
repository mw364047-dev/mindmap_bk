<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Reflection extends Model
{
    protected $fillable = ['user_id', 'mindmap_id', 'manfaat', 'kendala', 'rencana', 'dibagikan'];

    protected $casts = ['dibagikan' => 'boolean'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mindmap(): BelongsTo
    {
        return $this->belongsTo(Mindmap::class, 'mindmap_id');
    }
}
