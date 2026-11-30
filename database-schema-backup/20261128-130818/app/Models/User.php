<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'aktif',
        'consent_at',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'aktif' => 'boolean',
        'consent_at' => 'datetime',
        'last_login_at' => 'datetime',
    ];

    public function classesAsGuru(): HasMany
    {
        return $this->hasMany(SchoolClass::class, 'guru_id');
    }

    public function studentProfile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function materialsCreated(): HasMany
    {
        return $this->hasMany(Material::class, 'dibuat_oleh');
    }

    public function practiceTopicsCreated(): HasMany
    {
        return $this->hasMany(PracticeTopic::class, 'pembuat_id');
    }

    public function practiceAnswers(): HasMany
    {
        return $this->hasMany(PracticeAnswer::class);
    }

    public function mindmaps(): HasMany
    {
        return $this->hasMany(Mindmap::class);
    }

    public function teacherComments(): HasMany
    {
        return $this->hasMany(TeacherComment::class, 'guru_id');
    }

    public function reflections(): HasMany
    {
        return $this->hasMany(Reflection::class);
    }

    public function susResponses(): HasMany
    {
        return $this->hasMany(SusResponse::class);
    }

    public function observationSheetsAsGuru(): HasMany
    {
        return $this->hasMany(ObservationSheet::class, 'guru_id');
    }

    public function observationSheetsAsStudent(): HasMany
    {
        return $this->hasMany(ObservationSheet::class, 'user_id');
    }

    public function progressEntries(): HasMany
    {
        return $this->hasMany(Progress::class);
    }

    public function badges(): HasMany
    {
        return $this->hasMany(Badge::class);
    }

    public function revisionLogsCreated(): HasMany
    {
        return $this->hasMany(RevisionLog::class, 'dibuat_oleh');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }
}
