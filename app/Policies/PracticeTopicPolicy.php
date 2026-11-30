<?php

namespace App\Policies;

use App\Models\PracticeTopic;
use App\Models\User;

class PracticeTopicPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'guru' && $user->aktif;
    }

    public function view(User $user, PracticeTopic $topic): bool
    {
        if ($user->role !== 'guru' || ! $user->aktif) {
            return false;
        }

        if ((int) $topic->pembuat_id === (int) $user->id) {
            return true;
        }

        // Topik bawaan sistem dapat dibaca guru, tetapi tidak dapat diubah.
        return $topic->pembuat_id === null || $topic->creator?->role === 'admin';
    }

    public function create(User $user): bool
    {
        return $user->role === 'guru' && $user->aktif;
    }

    public function update(User $user, PracticeTopic $topic): bool
    {
        return $user->role === 'guru'
            && $user->aktif
            && (int) $topic->pembuat_id === (int) $user->id;
    }

    public function delete(User $user, PracticeTopic $topic): bool
    {
        return $this->update($user, $topic);
    }
}
