<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class StudentCardTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_regenerate_qr_token_and_generate_cards_pdf(): void
    {
        $admin = User::create([
            'name'     => 'Admin Card',
            'email'    => 'admin-card@example.test',
            'password' => 'password',
            'role'     => UserRole::Admin,
        ]);

        $year = AcademicYear::create([
            'name'       => '2030/2031',
            'start_date' => '2030-07-15',
            'end_date'   => '2031-06-20',
            'is_active'  => true,
        ]);

        $class = SchoolClass::create([
            'name'             => 'X-CARD',
            'academic_year_id' => $year->id,
        ]);

        $student = Student::create([
            'nis'       => '777001',
            'name'      => 'Kartu Siswa',
            'class_id'  => $class->id,
            'is_active' => true,
        ]);

        $oldToken = $student->qr_token;

        $this->actingAs($admin)
            ->post(route('students.regenerate-qr', $student->id))
            ->assertRedirect();

        $student->refresh();
        $this->assertNotEquals($oldToken, $student->qr_token);

        $response = $this->actingAs($admin)
            ->get(route('students.cards-pdf', ['kelas' => $class->id]));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }
}
