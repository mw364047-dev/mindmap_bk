<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Mindmap extends Model
{
    protected $fillable = ['user_id', 'topic_id', 'data_json', 'versi', 'status', 'dibagikan', 'lock_version'];

    protected $casts = [
        'data_json' => 'array',
        'versi' => 'integer',
        'dibagikan' => 'boolean',
        'lock_version' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(PracticeTopic::class, 'topic_id');
    }

    public function autoFeedbacks(): HasMany
    {
        return $this->hasMany(AutoFeedback::class, 'mindmap_id')->latest('created_at');
    }

    public function teacherComments(): HasMany
    {
        return $this->hasMany(TeacherComment::class, 'mindmap_id')->latest();
    }

    public function reflection(): HasOne
    {
        return $this->hasOne(Reflection::class, 'mindmap_id');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(MindmapVersion::class)->orderByDesc('versi');
    }}
