<?php

namespace App\Policies;

use App\Models\Student;
use App\Models\User;

class StudentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isWaliKelas();
    }

    public function view(User $user, Student $student): bool
    {
        if ($user->isAdmin() || $user->isPetugasScan()) {
            return true;
        }

        if ($user->isWaliKelas()) {
            return $student->schoolClass?->homeroom_teacher_id === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Student $student): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Student $student): bool
    {
        return $user->isAdmin();
    }
}
