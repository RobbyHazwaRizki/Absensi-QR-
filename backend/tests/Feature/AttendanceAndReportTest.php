<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class AttendanceAndReportTest extends TestCase
{
    use DatabaseTransactions;

    public function test_wali_kelas_can_input_izin_and_correct_attendance_with_audit_log(): void
    {
        $wali = User::create([
            'name'     => 'Wali Uji',
            'email'    => 'wali-uji@example.test',
            'password' => 'password',
            'role'     => UserRole::WaliKelas,
        ]);

        $year = AcademicYear::create([
            'name'       => '2036/2037',
            'start_date' => '2036-07-01',
            'end_date'   => '2037-06-30',
            'is_active'  => true,
        ]);

        $class = SchoolClass::create([
            'name'                => 'X-WALI',
            'academic_year_id'    => $year->id,
            'homeroom_teacher_id' => $wali->id,
        ]);

        $student = Student::create([
            'nis'       => '444001',
            'name'      => 'Siswa Izin',
            'class_id'  => $class->id,
            'is_active' => true,
        ]);

        $this->actingAs($wali)->post('/attendances/manual', [
            'student_id' => $student->id,
            'date'       => '2036-08-01',
            'status'     => AttendanceStatus::Izin->value,
            'notes'      => 'Acara keluarga',
        ])->assertRedirect();

        $attendance = Attendance::where('student_id', $student->id)
            ->whereDate('date', '2036-08-01')
            ->firstOrFail();

        $this->assertEquals(AttendanceStatus::Izin, $attendance->status);

        $this->actingAs($wali)->put(route('attendances.update', $attendance->id), [
            'status' => AttendanceStatus::Sakit->value,
            'notes'  => 'Surat dokter diterima',
        ])->assertRedirect();

        $attendance->refresh();
        $this->assertEquals(AttendanceStatus::Sakit, $attendance->status);

        $this->assertDatabaseHas('audit_logs', [
            'user_id'   => $wali->id,
            'action'    => 'attendance.corrected',
            'entity_id' => $attendance->id,
        ]);
    }

    public function test_wali_kelas_can_view_reports_and_export_excel_and_pdf(): void
    {
        $wali = User::create([
            'name'     => 'Wali Report',
            'email'    => 'wali-report@example.test',
            'password' => 'password',
            'role'     => UserRole::WaliKelas,
        ]);

        $this->actingAs($wali)->get('/reports')->assertStatus(200);

        $xlsx = $this->actingAs($wali)->get('/reports/export?format=xlsx');
        $xlsx->assertStatus(200);

        $pdf = $this->actingAs($wali)->get('/reports/export?format=pdf');
        $pdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
    }
}
