<?php

namespace App\Policies;

use App\Models\Mindmap;
use App\Models\User;

class MindmapPolicy
{
    public function create(User $user): bool
    {
        return $user->role === 'siswa';
    }

    public function viewAny(User $user): bool
    {
        // Admin tidak pernah mendapat akses baca terhadap isi mind map.
        return $user->role === 'siswa' || ($user->role === 'guru' && $user->aktif);
    }

    public function view(User $user, Mindmap $mindmap): bool
    {
        if ($user->role === 'admin') {
            return false;
        }

        if ($user->role === 'siswa') {
            return (int) $mindmap->user_id === (int) $user->id;
        }

        if ($user->role !== 'guru' || ! $user->aktif || ! $mindmap->dibagikan || $mindmap->status !== 'final') {
            return false;
        }

        $profile = $mindmap->user?->studentProfile;

        return (int) ($profile?->schoolClass?->guru_id ?? 0) === (int) $user->id;
    }

    public function update(User $user, Mindmap $mindmap): bool
    {
        return $user->role === 'siswa' && (int) $mindmap->user_id === (int) $user->id;
    }

    public function delete(User $user, Mindmap $mindmap): bool
    {
        return $user->role === 'siswa' && (int) $mindmap->user_id === (int) $user->id;
    }
}
