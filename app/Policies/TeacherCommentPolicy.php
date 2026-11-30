<?php

namespace App\Policies;

use App\Models\TeacherComment;
use App\Models\User;

class TeacherCommentPolicy
{
    public function update(User $user, TeacherComment $comment): bool
    {
        return $this->isOwnerOfActiveSharedComment($user, $comment);
    }

    public function delete(User $user, TeacherComment $comment): bool
    {
        return $this->isOwnerOfActiveSharedComment($user, $comment);
    }

    private function isOwnerOfActiveSharedComment(User $user, TeacherComment $comment): bool
    {
        if ($user->role !== 'guru' || ! $user->aktif || (int) $comment->guru_id !== (int) $user->id) {
            return false;
        }

        $mindmap = $comment->mindmap;
        if (! $mindmap || ! $mindmap->dibagikan || $mindmap->status !== 'final') {
            return false;
        }

        $assignedGuruId = $mindmap->user?->studentProfile?->schoolClass?->guru_id;

        return (int) $assignedGuruId === (int) $user->id;
    }
}
