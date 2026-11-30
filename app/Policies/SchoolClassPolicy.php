<?php

namespace App\Policies;

use App\Models\SchoolClass;
use App\Models\User;

class SchoolClassPolicy
{
    private function isAdmin(User $actor): bool
    {
        return $actor->role === 'admin' && $actor->aktif;
    }

    private function isAssignedTeacher(User $actor, SchoolClass $schoolClass): bool
    {
        return $actor->role === 'guru'
            && $actor->aktif
            && (int) $schoolClass->guru_id === (int) $actor->id;
    }

    public function viewAny(User $actor): bool
    {
        return $this->isAdmin($actor) || ($actor->role === 'guru' && $actor->aktif);
    }

    public function view(User $actor, SchoolClass $schoolClass): bool
    {
        return $this->isAdmin($actor) || $this->isAssignedTeacher($actor, $schoolClass);
    }

    public function monitor(User $actor, SchoolClass $schoolClass): bool
    {
        return $this->isAssignedTeacher($actor, $schoolClass);
    }

    public function export(User $actor, SchoolClass $schoolClass): bool
    {
        return $this->isAssignedTeacher($actor, $schoolClass);
    }

    public function create(User $actor): bool { return $this->isAdmin($actor); }
    public function update(User $actor, SchoolClass $schoolClass): bool { return $this->isAdmin($actor); }
    public function delete(User $actor, SchoolClass $schoolClass): bool { return $this->isAdmin($actor); }
}
