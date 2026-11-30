<?php

namespace App\Policies;

use App\Models\FeedbackTemplate;
use App\Models\User;

class FeedbackTemplatePolicy
{
    public function viewAny(User $user): bool { return $user->role === 'admin'; }
    public function view(User $user, FeedbackTemplate $template): bool { return $user->role === 'admin'; }
    public function create(User $user): bool { return $user->role === 'admin'; }
    public function update(User $user, FeedbackTemplate $template): bool { return $user->role === 'admin'; }
    public function delete(User $user, FeedbackTemplate $template): bool { return $user->role === 'admin'; }
}
