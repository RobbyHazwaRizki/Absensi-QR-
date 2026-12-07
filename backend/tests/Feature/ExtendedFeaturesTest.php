<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\ParentAbsentNotificationMail;
use App\Models\AcademicYear;
use App\Models\AttendanceFlag;
use App\Models\ScanDevice;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\Verification\DeviceDriver;
use App\Services\Verification\FaceDriver;
use App\Services\Verification\WebAuthnDriver;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ExtendedFeaturesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_f11_parent_absent_email_is_queued_on_auto_alpa(): void
    {
        Mail::fake();

        $year = AcademicYear::create([
            'name'       => '2037/2038',
            'start_date' => '2037-07-01',
            'end_date'   => '2038-06-30',
            'is_active'  => true,
        ]);

        $class = SchoolClass::create([
            'name'             => 'X-MAIL',
            'academic_year_id' => $year->id,
        ]);

        Student::create([
            'nis'          => '333001',
            'name'         => 'Siswa Email',
            'class_id'     => $class->id,
            'parent_email' => 'ortu-email@example.test',
            'is_active'    => true,
        ]);

        app(AttendanceService::class)->markAbsentForDate(Carbon::parse('2037-08-10'), sendEmail: true);

        Mail::assertQueued(ParentAbsentNotificationMail::class);
    }

    public function test_f12_and_f13_dashboard_trend_and_audit_logs(): void
    {
        $admin = User::create([
            'name'     => 'Admin Ext',
            'email'    => 'admin-ext@example.test',
            'password' => 'password',
            'role'     => UserRole::Admin,
        ]);

        $this->actingAs($admin)->get('/')->assertStatus(200);
        $this->actingAs($admin)->get('/audit-logs')->assertStatus(200);
    }

    public function test_f14_scan_device_and_device_driver(): void
    {
        $admin = User::create([
            'name'     => 'Admin Dev',
            'email'    => 'admin-dev@example.test',
            'password' => 'password',
            'role'     => UserRole::Admin,
        ]);

        $this->actingAs($admin)->post('/scan-devices', [
            'name' => 'Tablet Gerbang',
        ])->assertRedirect();

        $year = AcademicYear::create([
            'name'       => '2037/2038-DEV',
            'start_date' => '2037-07-01',
            'end_date'   => '2038-06-30',
            'is_active'  => true,
        ]);

        $class = SchoolClass::create([
            'name'             => 'X-DEV',
            'academic_year_id' => $year->id,
        ]);

        $student = Student::create([
            'nis'       => '333002',
            'name'      => 'Siswa Dev',
            'class_id'  => $class->id,
            'is_active' => true,
        ]);

        $device = ScanDevice::where('name', 'Tablet Gerbang')->firstOrFail();
        $driver = new DeviceDriver;

        $this->assertTrue($driver->verify(['device_token' => $device->device_token, 'student' => $student])->isPassed());
        $this->assertTrue($driver->verify(['device_token' => 'INVALID', 'student' => $student])->isFailed());
    }

    public function test_f15_f16_and_f17_anomaly_flags_and_offline_sync(): void
    {
        $admin = User::create([
            'name'     => 'Admin Sync',
            'email'    => 'admin-sync@example.test',
            'password' => 'password',
            'role'     => UserRole::Admin,
        ]);

        $year = AcademicYear::create([
            'name'       => '2038/2039',
            'start_date' => '2038-07-01',
            'end_date'   => '2039-06-30',
            'is_active'  => true,
        ]);

        $class = SchoolClass::create([
            'name'             => 'X-SYNC',
            'academic_year_id' => $year->id,
        ]);

        $student = Student::create([
            'nis'       => '222001',
            'name'      => 'Siswa Sync',
            'class_id'  => $class->id,
            'is_active' => true,
        ]);

        // Offline sync at 22:00 triggers outside_hours flag
        $this->actingAs($admin)->postJson('/scan/sync', [
            'scans' => [
                [
                    'qr_token'   => $student->qr_token,
                    'scanned_at' => '2038-08-10 22:00:00',
                ],
            ],
        ])->assertStatus(200)->assertJsonPath('synced', 1);

        $flag = AttendanceFlag::where('type', 'outside_hours')->latest()->firstOrFail();

        $this->actingAs($admin)->get('/flags')->assertStatus(200);
        $this->actingAs($admin)->put(route('flags.update', $flag->id), [
            'review_status' => 'resolved',
        ])->assertRedirect();

        $this->assertEquals('resolved', $flag->fresh()->review_status);
    }

    public function test_f18_and_f19_biometric_drivers_and_consent_lifecycle(): void
    {
        $admin = User::create([
            'name'     => 'Admin Bio',
            'email'    => 'admin-bio@example.test',
            'password' => 'password',
            'role'     => UserRole::Admin,
        ]);

        $year = AcademicYear::create([
            'name'       => '2039/2040',
            'start_date' => '2039-07-01',
            'end_date'   => '2040-06-30',
            'is_active'  => true,
        ]);

        $class = SchoolClass::create([
            'name'             => 'X-BIO',
            'academic_year_id' => $year->id,
        ]);

        $student = Student::create([
            'nis'       => '111001',
            'name'      => 'Siswa Bio',
            'class_id'  => $class->id,
            'is_active' => true,
        ]);

        $faceDriver = new FaceDriver;
        $webAuthnDriver = new WebAuthnDriver;

        // Without consent -> needs_review (fallback)
        $this->assertEquals('needs_review', $faceDriver->verify(['student' => $student])->status);
        $this->assertEquals('needs_review', $webAuthnDriver->verify(['student' => $student])->status);

        // Grant consent + template
        $this->actingAs($admin)->post(route('students.consents.store', $student->id), [
            'type'       => 'face',
            'granted_by' => 'Orang Tua Siswa',
            'template'   => 'encrypted-face-embedding-vector',
        ])->assertRedirect();

        $this->assertTrue($faceDriver->verify([
            'student'         => $student,
            'face_score'      => 0.92,
            'liveness_passed' => true,
        ])->isPassed());

        // Revoke consent
        $this->actingAs($admin)->delete(route('students.consents.revoke', $student->id), [
            'type' => 'face',
        ])->assertRedirect();

        $this->assertEquals('needs_review', $faceDriver->verify(['student' => $student])->status);
    }
}
