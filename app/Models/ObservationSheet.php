<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ObservationSheet extends Model
{
    protected $fillable = ['guru_id', 'user_id', 'jenis', 'aspek', 'hasil', 'catatan'];

    protected $casts = ['hasil' => 'integer'];

    public function guru(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guru_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
