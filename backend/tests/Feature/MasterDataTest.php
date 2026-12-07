<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use DatabaseTransactions;

    private function createAdmin(): User
    {
        return User::create([
            'name'     => 'Admin Master',
            'email'    => 'admin-master@example.test',
            'password' => 'password',
            'role'     => UserRole::Admin,
        ]);
    }

    public function test_admin_can_create_academic_year_and_class(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)->post('/academic-years', [
            'name'       => '2027/2028',
            'start_date' => '2027-07-15',
            'end_date'   => '2028-06-20',
            'is_active'  => true,
        ])->assertRedirect();

        $year = AcademicYear::where('name', '2027/2028')->firstOrFail();
        $this->assertTrue($year->is_active);

        $this->actingAs($admin)->post('/classes', [
            'name'             => 'XII-IPA-1',
            'academic_year_id' => $year->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('classes', [
            'name'             => 'XII-IPA-1',
            'academic_year_id' => $year->id,
        ]);
    }

    public function test_admin_can_create_student_with_private_photo_and_view_it(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();

        $year = AcademicYear::create([
            'name'       => '2028/2029',
            'start_date' => '2028-07-15',
            'end_date'   => '2029-06-20',
            'is_active'  => true,
        ]);

        $class = SchoolClass::create([
            'name'             => 'X-TEST',
            'academic_year_id' => $year->id,
        ]);

        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $photo = UploadedFile::fake()->createWithContent('siswa.png', $pngBytes);

        $this->actingAs($admin)->post('/students', [
            'nis'          => '9990001',
            'name'         => 'Budi Uji',
            'class_id'     => $class->id,
            'parent_email' => 'ortu@example.test',
            'photo'        => $photo,
        ])->assertRedirect('/students');

        $student = Student::where('nis', '9990001')->firstOrFail();
        $this->assertNotEmpty($student->qr_token);
        $this->assertNotNull($student->photo_path);
        Storage::disk('local')->assertExists($student->photo_path);

        // Guest cannot access private photo
        auth()->logout();
        $this->get(route('students.photo', $student->id))->assertRedirect('/login');

        // Admin can access private photo
        $this->actingAs($admin)->get(route('students.photo', $student->id))->assertStatus(200);
    }

    public function test_admin_can_import_students_from_csv(): void
    {
        $admin = $this->createAdmin();

        $year = AcademicYear::create([
            'name'       => '2029/2030',
            'start_date' => '2029-07-15',
            'end_date'   => '2030-06-20',
            'is_active'  => true,
        ]);

        $class = SchoolClass::create([
            'name'             => 'XI-CSV',
            'academic_year_id' => $year->id,
        ]);

        $csvContent = "nis,name,class_name,parent_email\n888001,Siti CSV,XI-CSV,siti.ortu@example.test\n";
        $file = UploadedFile::fake()->createWithContent('students.csv', $csvContent);

        $this->actingAs($admin)
            ->post('/students/import', ['file' => $file])
            ->assertRedirect();

        $this->assertDatabaseHas('students', [
            'nis'      => '888001',
            'name'     => 'Siti CSV',
            'class_id' => $class->id,
        ]);
    }
}
