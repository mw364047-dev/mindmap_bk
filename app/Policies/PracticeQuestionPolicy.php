<?php

namespace App\Policies;

use App\Models\PracticeQuestion;
use App\Models\PracticeTopic;
use App\Models\User;

class PracticeQuestionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'guru' && $user->aktif;
    }

    public function view(User $user, PracticeQuestion $question): bool
    {
        return $question->topic !== null
            && app(PracticeTopicPolicy::class)->view($user, $question->topic);
    }

    public function create(User $user, PracticeTopic $topic): bool
    {
        return app(PracticeTopicPolicy::class)->update($user, $topic);
    }

    public function update(User $user, PracticeQuestion $question): bool
    {
        return $question->topic !== null
            && app(PracticeTopicPolicy::class)->update($user, $question->topic);
    }

    public function delete(User $user, PracticeQuestion $question): bool
    {
        return $this->update($user, $question);
    }
}
