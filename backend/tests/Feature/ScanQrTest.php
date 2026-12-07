<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\AttendanceRule;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ScanQrTest extends TestCase
{
    use DatabaseTransactions;

    public function test_petugas_can_scan_qr_and_duplicate_scan_is_rejected(): void
    {
        $petugas = User::create([
            'name'     => 'Petugas Scan Test',
            'email'    => 'petugas-scan-test@example.test',
            'password' => 'password',
            'role'     => UserRole::PetugasScan,
        ]);

        $year = AcademicYear::create([
            'name'       => '2031/2032',
            'start_date' => '2031-07-15',
            'end_date'   => '2032-06-20',
            'is_active'  => true,
        ]);

        $class = SchoolClass::create([
            'name'             => 'X-SCAN',
            'academic_year_id' => $year->id,
        ]);

        AttendanceRule::create([
            'name'       => 'Rule Test',
            'class_id'   => $class->id,
            'start_time' => '07:00:00',
            'late_after' => '07:30:00',
            'is_active'  => true,
        ]);

        $student = Student::create([
            'nis'       => '666001',
            'name'      => 'Siswa Scan',
            'class_id'  => $class->id,
            'is_active' => true,
        ]);

        // First scan succeeds
        $this->actingAs($petugas)
            ->postJson('/scan', ['qr_token' => $student->qr_token])
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('student.nis', '666001')
            ->assertJsonPath('attendance.verification_method', 'qr_foto');

        // Second scan on the same day is rejected
        $this->actingAs($petugas)
            ->postJson('/scan', ['qr_token' => $student->qr_token])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_manual_nis_fallback_works_and_inactive_student_is_rejected(): void
    {
        $petugas = User::create([
            'name'     => 'Petugas Manual',
            'email'    => 'petugas-manual@example.test',
            'password' => 'password',
            'role'     => UserRole::PetugasScan,
        ]);

        $year = AcademicYear::create([
            'name'       => '2032/2033',
            'start_date' => '2032-07-15',
            'end_date'   => '2033-06-20',
            'is_active'  => true,
        ]);

        $class = SchoolClass::create([
            'name'             => 'X-MANUAL',
            'academic_year_id' => $year->id,
        ]);

        $activeStudent = Student::create([
            'nis'       => '666002',
            'name'      => 'Siswa Aktif',
            'class_id'  => $class->id,
            'is_active' => true,
        ]);

        $inactiveStudent = Student::create([
            'nis'       => '666003',
            'name'      => 'Siswa Nonaktif',
            'class_id'  => $class->id,
            'is_active' => false,
        ]);

        $this->actingAs($petugas)
            ->postJson('/scan', ['nis' => $activeStudent->nis])
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->actingAs($petugas)
            ->postJson('/scan', ['qr_token' => $inactiveStudent->qr_token])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }
}
