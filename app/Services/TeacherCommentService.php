<?php

namespace App\Services;

use App\Models\Mindmap;
use App\Models\TeacherComment;
use App\Models\User;

class TeacherCommentService
{
    public function create(Mindmap $mindmap, User $teacher, string $comment): TeacherComment
    {
        return $mindmap->teacherComments()->create([
            'guru_id' => $teacher->id,
            'komentar' => trim($comment),
        ]);
    }

    public function update(TeacherComment $teacherComment, string $comment): TeacherComment
    {
        $teacherComment->update(['komentar' => trim($comment)]);

        return $teacherComment->refresh();
    }

    public function delete(TeacherComment $teacherComment): void
    {
        $teacherComment->delete();
    }
}
