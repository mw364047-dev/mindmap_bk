<?php

namespace Tests\Unit;

use App\Models\SchoolClass;
use App\Models\User;
use App\Policies\SchoolClassPolicy;
use PHPUnit\Framework\TestCase;

class SchoolClassPolicyTest extends TestCase
{
    public function test_teacher_can_monitor_only_the_class_assigned_to_them(): void
    {
        $teacherOne = new User();
        $teacherOne->id = 10;
        $teacherOne->role = 'guru';
        $teacherOne->aktif = true;

        $teacherTwo = new User();
        $teacherTwo->id = 20;
        $teacherTwo->role = 'guru';
        $teacherTwo->aktif = true;

        $classOne = new SchoolClass();
        $classOne->id = 101;
        $classOne->guru_id = 10;

        $classTwo = new SchoolClass();
        $classTwo->id = 202;
        $classTwo->guru_id = 20;

        $policy = new SchoolClassPolicy();

        self::assertTrue($policy->view($teacherOne, $classOne));
        self::assertTrue($policy->monitor($teacherOne, $classOne));
        self::assertTrue($policy->export($teacherOne, $classOne));
        self::assertFalse($policy->view($teacherOne, $classTwo));
        self::assertFalse($policy->monitor($teacherOne, $classTwo));
        self::assertFalse($policy->export($teacherOne, $classTwo));
        self::assertFalse($policy->view($teacherTwo, $classOne));
    }

    public function test_inactive_teacher_cannot_monitor_assigned_class(): void
    {
        $teacher = new User();
        $teacher->id = 10;
        $teacher->role = 'guru';
        $teacher->aktif = false;

        $schoolClass = new SchoolClass();
        $schoolClass->guru_id = 10;

        self::assertFalse((new SchoolClassPolicy())->monitor($teacher, $schoolClass));
    }
}
