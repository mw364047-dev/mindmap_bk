<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutoFeedback extends Model
{
    protected $table = 'auto_feedbacks';

    public $timestamps = false;

    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    protected $fillable = ['mindmap_id', 'hasil_cek', 'jumlah_terpenuhi', 'created_at'];

    protected $casts = [
        'hasil_cek' => 'array',
        'jumlah_terpenuhi' => 'integer',
        'created_at' => 'datetime',
    ];

    public function mindmap(): BelongsTo
    {
        return $this->belongsTo(Mindmap::class, 'mindmap_id');
    }
}
