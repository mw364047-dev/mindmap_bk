<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    private function isAdmin(User $actor): bool
    {
        return $actor->role === 'admin' && $actor->aktif;
    }

    private function isManagedAccount(User $target): bool
    {
        return in_array($target->role, ['guru', 'siswa'], true);
    }

    public function viewAny(User $actor): bool { return $this->isAdmin($actor); }
    public function create(User $actor): bool { return $this->isAdmin($actor); }

    public function update(User $actor, User $target): bool
    {
        return $this->isAdmin($actor) && $this->isManagedAccount($target);
    }

    public function delete(User $actor, User $target): bool
    {
        return $this->isAdmin($actor)
            && $actor->id !== $target->id
            && $this->isManagedAccount($target);
    }

    public function toggleActive(User $actor, User $target): bool
    {
        return $this->delete($actor, $target);
    }

    public function resetPassword(User $actor, User $target): bool
    {
        return $this->update($actor, $target);
    }
}
