<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Holiday;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SettingsAndAutoAlpaTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_save_time_rule_and_holiday(): void
    {
        $admin = User::create([
            'name'     => 'Admin Settings',
            'email'    => 'admin-settings@example.test',
            'password' => 'password',
            'role'     => UserRole::Admin,
        ]);

        $this->actingAs($admin)->put('/settings', [
            'action'     => 'save_rule',
            'name'       => 'Aturan Uji',
            'start_time' => '07:00',
            'late_after' => '07:15',
            'is_active'  => true,
        ])->assertRedirect();

        $this->assertDatabaseHas('attendance_rules', [
            'name'       => 'Aturan Uji',
            'start_time' => '07:00:00',
            'late_after' => '07:15:00',
        ]);

        $this->actingAs($admin)->put('/settings', [
            'action'      => 'store_holiday',
            'date'        => '2035-08-17',
            'description' => 'HUT RI',
        ])->assertRedirect();

        $this->assertDatabaseHas('holidays', [
            'date'        => '2035-08-17',
            'description' => 'HUT RI',
        ]);
    }

    public function test_auto_alpa_marks_absent_on_weekday_and_skips_holiday(): void
    {
        $year = AcademicYear::create([
            'name'       => '2035/2036',
            'start_date' => '2035-07-01',
            'end_date'   => '2036-06-30',
            'is_active'  => true,
        ]);

        $class = SchoolClass::create([
            'name'             => 'X-ALPA',
            'academic_year_id' => $year->id,
        ]);

        $student = Student::create([
            'nis'       => '555001',
            'name'      => 'Siswa Alpa',
            'class_id'  => $class->id,
            'is_active' => true,
        ]);

        $service = app(AttendanceService::class);

        // Monday 2035-08-20 (weekday, not holiday)
        $weekday = Carbon::parse('2035-08-20');
        $marked = $service->markAbsentForDate($weekday, sendEmail: false);
        $this->assertGreaterThanOrEqual(1, $marked);

        $this->assertDatabaseHas('attendances', [
            'student_id' => $student->id,
            'date'       => '2035-08-20',
            'status'     => AttendanceStatus::Alpa->value,
        ]);

        // Holiday 2035-08-21
        Holiday::create(['date' => '2035-08-21', 'description' => 'Libur Uji']);
        $holidayDate = Carbon::parse('2035-08-21');
        $this->assertEquals(0, $service->markAbsentForDate($holidayDate, sendEmail: false));
        $this->assertNull(Attendance::where('student_id', $student->id)->whereDate('date', '2035-08-21')->first());
    }
}
