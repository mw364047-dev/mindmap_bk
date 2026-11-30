<?php

namespace App\Policies;

use App\Models\User;

class DataMaintenancePolicy
{
    public function view(User $user): bool { return $user->role === 'admin'; }
    public function clear(User $user): bool { return $user->role === 'admin'; }
}
