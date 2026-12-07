<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ClassController extends Controller
{
    public function index(): Response
    {
        $classes = SchoolClass::with(['academicYear', 'homeroomTeacher'])
            ->withCount('students')
            ->orderBy('name')
            ->get();

        $academicYears = AcademicYear::orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->get();

        $teachers = User::where('role', UserRole::WaliKelas)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return Inertia::render('Classes/Index', [
            'classes'       => $classes,
            'academicYears' => $academicYears,
            'teachers'      => $teachers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'                => [
                'required',
                'string',
                'max:50',
                Rule::unique('classes', 'name')->where('academic_year_id', $request->input('academic_year_id')),
            ],
            'academic_year_id'    => ['required', 'integer', 'exists:academic_years,id'],
            'homeroom_teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::WaliKelas->value)],
        ]);

        SchoolClass::create($data);

        return back()->with('success', 'Kelas berhasil ditambahkan.');
    }

    public function update(Request $request, SchoolClass $class): RedirectResponse
    {
        $data = $request->validate([
            'name'                => [
                'required',
                'string',
                'max:50',
                Rule::unique('classes', 'name')
                    ->where('academic_year_id', $request->input('academic_year_id'))
                    ->ignore($class->id),
            ],
            'academic_year_id'    => ['required', 'integer', 'exists:academic_years,id'],
            'homeroom_teacher_id' => ['nullable', 'integer', Rule::exists('users', 'id')->where('role', UserRole::WaliKelas->value)],
        ]);

        $class->update($data);

        return back()->with('success', 'Kelas berhasil diperbarui.');
    }

    public function destroy(SchoolClass $class): RedirectResponse
    {
        if ($class->students()->exists()) {
            return back()->with('error', 'Kelas tidak dapat dihapus karena masih memiliki siswa.');
        }

        $class->delete();

        return back()->with('success', 'Kelas berhasil dihapus.');
    }
}
