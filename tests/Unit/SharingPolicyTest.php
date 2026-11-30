<?php

namespace Tests\Unit;

use App\Models\Mindmap;
use App\Models\Reflection;
use App\Models\SchoolClass;
use App\Models\StudentProfile;
use App\Models\User;
use App\Policies\MindmapPolicy;
use App\Policies\ReflectionPolicy;
use PHPUnit\Framework\TestCase;

class SharingPolicyTest extends TestCase
{
    public function test_teacher_cannot_view_a_mindmap_until_student_shares_it(): void
    {
        [$student, $teacher] = $this->studentAndAssignedTeacher();

        $mindmap = new Mindmap();
        $mindmap->user_id = $student->id;
        $mindmap->status = 'final';
        $mindmap->dibagikan = false;
        $mindmap->setRelation('user', $student);

        $policy = new MindmapPolicy();
        self::assertFalse($policy->view($teacher, $mindmap));

        $mindmap->dibagikan = true;
        self::assertTrue($policy->view($teacher, $mindmap));

        $mindmap->status = 'draf';
        self::assertFalse($policy->view($teacher, $mindmap));
    }

    public function test_reflection_permission_is_independent_from_mindmap_permission(): void
    {
        [$student, $teacher] = $this->studentAndAssignedTeacher();

        $mindmap = new Mindmap();
        $mindmap->user_id = $student->id;
        $mindmap->status = 'final';
        $mindmap->dibagikan = false;

        $reflection = new Reflection();
        $reflection->user_id = $student->id;
        $reflection->dibagikan = false;
        $reflection->setRelation('user', $student);
        $reflection->setRelation('mindmap', $mindmap);

        $policy = new ReflectionPolicy();
        self::assertFalse($policy->view($teacher, $reflection));

        $reflection->dibagikan = true;
        self::assertTrue($policy->view($teacher, $reflection));

        $otherTeacher = new User();
        $otherTeacher->id = 77;
        $otherTeacher->role = 'guru';
        $otherTeacher->aktif = true;
        self::assertFalse($policy->view($otherTeacher, $reflection));
    }

    private function studentAndAssignedTeacher(): array
    {
        $student = new User();
        $student->id = 25;
        $student->role = 'siswa';

        $teacher = new User();
        $teacher->id = 40;
        $teacher->role = 'guru';
        $teacher->aktif = true;

        $schoolClass = new SchoolClass();
        $schoolClass->guru_id = $teacher->id;

        $profile = new StudentProfile();
        $profile->setRelation('schoolClass', $schoolClass);
        $student->setRelation('studentProfile', $profile);

        return [$student, $teacher];
    }
}
