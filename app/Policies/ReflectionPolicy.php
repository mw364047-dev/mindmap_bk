<?php

namespace App\Policies;

use App\Models\Reflection;
use App\Models\User;

class ReflectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'siswa' || ($user->role === 'guru' && $user->aktif);
    }

    public function view(User $user, Reflection $reflection): bool
    {
        if ($user->role === 'admin') {
            return false;
        }

        if ($user->role === 'siswa') {
            return (int) $reflection->user_id === (int) $user->id;
        }

        if (
            $user->role !== 'guru'
            || ! $user->aktif
            || ! $reflection->dibagikan
            || $reflection->mindmap?->status !== 'final'
        ) {
            return false;
        }

        $profile = $reflection->user?->studentProfile;

        return (int) ($profile?->schoolClass?->guru_id ?? 0) === (int) $user->id;
    }

    public function update(User $user, Reflection $reflection): bool
    {
        return $user->role === 'siswa' && (int) $reflection->user_id === (int) $user->id;
    }

    public function delete(User $user, Reflection $reflection): bool
    {
        return $user->role === 'siswa' && (int) $reflection->user_id === (int) $user->id;
    }
}
