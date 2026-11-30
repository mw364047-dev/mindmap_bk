<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MindmapVersion extends Model
{
    protected $fillable = ['mindmap_id', 'versi', 'data_json', 'finalized_at'];

    protected $casts = [
        'versi' => 'integer',
        'data_json' => 'array',
        'finalized_at' => 'datetime',
    ];

    public function mindmap(): BelongsTo
    {
        return $this->belongsTo(Mindmap::class);
    }
}
