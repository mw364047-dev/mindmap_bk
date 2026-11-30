<?php

namespace Tests\Unit;

use App\Models\Mindmap;
use App\Models\User;
use App\Policies\MindmapPolicy;
use PHPUnit\Framework\TestCase;

class MindmapPolicyTest extends TestCase
{
    public function test_student_can_only_edit_their_own_mindmap(): void
    {
        $owner = new User();
        $owner->id = 10;
        $owner->role = 'siswa';

        $otherStudent = new User();
        $otherStudent->id = 11;
        $otherStudent->role = 'siswa';

        $teacher = new User();
        $teacher->id = 12;
        $teacher->role = 'guru';

        $map = new Mindmap();
        $map->user_id = 10;

        $policy = new MindmapPolicy();
        self::assertTrue($policy->view($owner, $map));
        self::assertTrue($policy->update($owner, $map));
        self::assertFalse($policy->view($otherStudent, $map));
        self::assertFalse($policy->update($otherStudent, $map));
        self::assertFalse($policy->update($teacher, $map));
    }

    public function test_only_students_can_create_a_mindmap(): void
    {
        $student = new User();
        $student->role = 'siswa';

        $teacher = new User();
        $teacher->role = 'guru';

        $admin = new User();
        $admin->role = 'admin';

        $policy = new MindmapPolicy();
        self::assertTrue($policy->create($student));
        self::assertFalse($policy->create($teacher));
        self::assertFalse($policy->create($admin));
    }
}
