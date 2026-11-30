<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RevisionLog extends Model
{
    protected $fillable = ['temuan', 'sumber', 'tindakan', 'status', 'dibuat_oleh', 'tanggal'];

    protected $casts = ['tanggal' => 'date'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
