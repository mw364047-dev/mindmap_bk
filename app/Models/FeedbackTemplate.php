<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FeedbackTemplate extends Model
{
    protected $fillable = ['aturan_no', 'pesan', 'aktif'];

    protected $casts = ['aturan_no' => 'integer', 'aktif' => 'boolean'];
}
