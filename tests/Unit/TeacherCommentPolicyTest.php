<?php

namespace Tests\Unit;

use App\Models\Mindmap;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\TeacherComment;
use App\Models\User;
use App\Policies\TeacherCommentPolicy;
use PHPUnit\Framework\TestCase;

class TeacherCommentPolicyTest extends TestCase
{
    public function test_only_assigned_teacher_can_edit_comment_on_currently_shared_mindmap(): void
    {
        [$teacher, $otherTeacher, $mindmap, $comment] = $this->commentContext();
        $policy = new TeacherCommentPolicy();

        self::assertTrue($policy->update($teacher, $comment));
        self::assertTrue($policy->delete($teacher, $comment));
        self::assertFalse($policy->update($otherTeacher, $comment));

        $mindmap->dibagikan = false;
        self::assertFalse($policy->update($teacher, $comment));

        $mindmap->dibagikan = true;
        $mindmap->status = 'draf';
        self::assertFalse($policy->delete($teacher, $comment));
    }

    private function commentContext(): array
    {
        $teacher = new User();
        $teacher->id = 11;
        $teacher->role = 'guru';
        $teacher->aktif = true;

        $otherTeacher = new User();
        $otherTeacher->id = 22;
        $otherTeacher->role = 'guru';
        $otherTeacher->aktif = true;

        $student = new User();
        $student->id = 33;
        $student->role = 'siswa';

        $schoolClass = new SchoolClass();
        $schoolClass->guru_id = $teacher->id;
        $profile = new StudentProfile();
        $profile->setRelation('schoolClass', $schoolClass);
        $student->setRelation('studentProfile', $profile);

        $mindmap = new Mindmap();
        $mindmap->user_id = $student->id;
        $mindmap->status = 'final';
        $mindmap->dibagikan = true;
        $mindmap->setRelation('user', $student);

        $comment = new TeacherComment();
        $comment->guru_id = $teacher->id;
        $comment->setRelation('mindmap', $mindmap);

        return [$teacher, $otherTeacher, $mindmap, $comment];
    }
}
