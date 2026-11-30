<?php

namespace App\Policies;

use App\Models\RevisionLog;
use App\Models\User;

class RevisionLogPolicy
{
    public function viewAny(User $user): bool { return $user->role === 'admin'; }
    public function view(User $user, RevisionLog $log): bool { return $user->role === 'admin'; }
    public function create(User $user): bool { return $user->role === 'admin'; }
    public function update(User $user, RevisionLog $log): bool { return $user->role === 'admin'; }
    public function delete(User $user, RevisionLog $log): bool { return $user->role === 'admin'; }
}
