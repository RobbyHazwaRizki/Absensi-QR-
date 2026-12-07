<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\Student;
use App\Models\User;

class AttendancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isWaliKelas();
    }

    public function correct(User $user, Attendance $attendance): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isWaliKelas()) {
            return $attendance->student?->schoolClass?->homeroom_teacher_id === $user->id;
        }

        return false;
    }

    public function recordManual(User $user, Student $student): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isWaliKelas()) {
            return $student->schoolClass?->homeroom_teacher_id === $user->id;
        }

        return false;
    }
}
