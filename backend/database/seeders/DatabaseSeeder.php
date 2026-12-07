<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\AttendanceRule;
use App\Models\Holiday;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Demo per Role
        $admin = User::updateOrCreate(
            ['email' => 'admin@demo.test'],
            [
                'name'     => 'Admin Sekolah',
                'password' => 'password',
                'role'     => UserRole::Admin,
            ]
        );

        $wali1 = User::updateOrCreate(
            ['email' => 'walikelas@demo.test'],
            [
                'name'     => 'Budi Santoso, S.Pd',
                'password' => 'password',
                'role'     => UserRole::WaliKelas,
            ]
        );

        $wali2 = User::updateOrCreate(
            ['email' => 'walikelas2@demo.test'],
            [
                'name'     => 'Siti Rahayu, S.Pd',
                'password' => 'password',
                'role'     => UserRole::WaliKelas,
            ]
        );

        $petugas = User::updateOrCreate(
            ['email' => 'petugas@demo.test'],
            [
                'name'     => 'Andi Pratama (Piket)',
                'password' => 'password',
                'role'     => UserRole::PetugasScan,
            ]
        );

        // 2. Tahun Ajaran Aktif
        $academicYear = AcademicYear::updateOrCreate(
            ['name' => '2026/2027'],
            [
                'start_date' => '2026-07-15',
                'end_date'   => '2027-06-20',
                'is_active'  => true,
            ]
        );

        // 3. Kelas
        $classXA = SchoolClass::updateOrCreate(
            ['name' => 'X-A', 'academic_year_id' => $academicYear->id],
            ['homeroom_teacher_id' => $wali1->id]
        );

        $classXB = SchoolClass::updateOrCreate(
            ['name' => 'X-B', 'academic_year_id' => $academicYear->id],
            ['homeroom_teacher_id' => $wali2->id]
        );

        $classXIA = SchoolClass::updateOrCreate(
            ['name' => 'XI-A', 'academic_year_id' => $academicYear->id],
            ['homeroom_teacher_id' => $wali1->id]
        );

        // 4. Aturan Waktu Default
        AttendanceRule::updateOrCreate(
            ['name' => 'Aturan Jam Masuk Sekolah', 'class_id' => null],
            [
                'start_time' => '07:00:00',
                'late_after' => '07:30:00',
                'is_active'  => true,
            ]
        );

        // 5. Hari Libur Contoh
        Holiday::updateOrCreate(
            ['date' => '2026-12-25'],
            ['description' => 'Hari Raya Natal']
        );

        // 6. Siswa Dummy + Placeholder Avatar SVG di Private Storage
        $classes = [$classXA, $classXB, $classXIA];
        $sampleNames = [
            ['2026001', 'Ahmad Fauzan'],
            ['2026002', 'Aulia Putri'],
            ['2026003', 'Bagas Saputra'],
            ['2026004', 'Citra Lestari'],
            ['2026005', 'Dimas Prasetyo'],
            ['2026006', 'Eka Wulandari'],
            ['2026007', 'Fajar Nugroho'],
            ['2026008', 'Gita Permata'],
            ['2026009', 'Hendra Wijaya'],
            ['2026010', 'Indah Kusuma'],
            ['2026011', 'Joko Susilo'],
            ['2026012', 'Kartika Sari'],
            ['2026013', 'Lukman Hakim'],
            ['2026014', 'Maya Anggraini'],
            ['2026015', 'Naufal Ramadhan'],
        ];

        $colors = ['#2563eb', '#059669', '#d97706', '#dc2626', '#7c3aed', '#0891b2'];
        $students = [];

        foreach ($sampleNames as $idx => [$nis, $name]) {
            $class = $classes[$idx % count($classes)];
            $initials = collect(explode(' ', $name))->map(fn ($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode('');
            $bg = $colors[$idx % count($colors)];

            $photoPath = "students/{$nis}.svg";
            if (! Storage::disk('local')->exists($photoPath)) {
                $svg = <<<SVG
                <svg xmlns="http://www.w3.org/2000/svg" width="240" height="240" viewBox="0 0 240 240">
                  <rect width="240" height="240" rx="24" fill="{$bg}"/>
                  <text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="Arial, sans-serif" font-size="84" font-weight="bold">{$initials}</text>
                </svg>
                SVG;
                Storage::disk('local')->put($photoPath, $svg);
            }

            $students[] = Student::updateOrCreate(
                ['nis' => $nis],
                [
                    'name'         => $name,
                    'class_id'     => $class->id,
                    'photo_path'   => $photoPath,
                    'parent_email' => 'ortu.'.strtolower(str_replace(' ', '.', $name)).'@demo.test',
                    'is_active'    => true,
                ]
            );
        }

        // 7. Data Absensi 5 Hari Terakhir (untuk Dashboard & Rekap demo)
        $today = Carbon::today();
        for ($d = 4; $d >= 1; $d--) {
            $date = $today->copy()->subDays($d);
            if ($date->isWeekend()) {
                continue;
            }

            foreach ($students as $i => $student) {
                $roll = ($i + $d) % 10;
                if ($roll <= 6) {
                    $status = AttendanceStatus::Hadir;
                    $scanTime = sprintf('06:%02d:00', 35 + ($i % 20));
                    $source = 'scan';
                } elseif ($roll === 7) {
                    $status = AttendanceStatus::Terlambat;
                    $scanTime = sprintf('07:%02d:00', 35 + ($i % 20));
                    $source = 'scan';
                } elseif ($roll === 8) {
                    $status = AttendanceStatus::Izin;
                    $scanTime = null;
                    $source = 'manual';
                } else {
                    $status = AttendanceStatus::Alpa;
                    $scanTime = null;
                    $source = 'auto';
                }

                Attendance::updateOrCreate(
                    ['student_id' => $student->id, 'date' => $date->toDateString()],
                    [
                        'scan_time'           => $scanTime,
                        'status'              => $status,
                        'verification_method' => $source === 'scan' ? 'qr_foto' : 'manual',
                        'source'              => $source,
                        'notes'               => $status === AttendanceStatus::Izin ? 'Acara keluarga' : null,
                        'created_by'          => $source === 'scan' ? $petugas->id : $admin->id,
                    ]
                );
            }
        }
    }
}
