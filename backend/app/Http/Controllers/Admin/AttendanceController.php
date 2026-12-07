<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAttendanceRequest;
use App\Models\Attendance;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
    ) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $rawDate = (string) $request->query('date', '');
        try {
            $date = $rawDate !== '' ? Carbon::parse($rawDate)->toDateString() : Carbon::today()->toDateString();
        } catch (\Throwable) {
            $date = Carbon::today()->toDateString();
        }
        $classId = $request->query('class_id');
        $status = $request->query('status');

        $classesQuery = SchoolClass::orderBy('name');
        $studentsQuery = Student::with('schoolClass')->active()->orderBy('name');
        $attendancesQuery = Attendance::with(['student.schoolClass', 'creator'])
            ->whereDate('date', $date)
            ->latest('updated_at');

        if ($user->isWaliKelas()) {
            $allowedClassIds = $user->classes()->pluck('id');
            $classesQuery->whereIn('id', $allowedClassIds);
            $studentsQuery->whereIn('class_id', $allowedClassIds);
            $attendancesQuery->whereHas('student', fn ($q) => $q->whereIn('class_id', $allowedClassIds));
        }

        if ($classId) {
            $attendancesQuery->whereHas('student', fn ($q) => $q->where('class_id', $classId));
        }

        if ($status) {
            $attendancesQuery->where('status', $status);
        }

        return Inertia::render('Attendances/Index', [
            'attendances' => $attendancesQuery->paginate(20)->withQueryString(),
            'classes'     => $classesQuery->get(['id', 'name']),
            'students'    => $studentsQuery->get(['id', 'nis', 'name', 'class_id']),
            'filters'     => [
                'date'     => $date,
                'class_id' => $classId ? (int) $classId : null,
                'status'   => $status,
            ],
        ]);
    }

    public function storeManual(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'date'       => ['required', 'date'],
            'status'     => ['required', Rule::in(array_column(AttendanceStatus::cases(), 'value'))],
            'notes'      => ['nullable', 'string', 'max:500'],
        ]);

        $student = Student::with('schoolClass')->findOrFail($data['student_id']);
        $user = $request->user();

        if ($user->isWaliKelas() && $student->schoolClass?->homeroom_teacher_id !== $user->id) {
            abort(403, 'Anda hanya dapat menginput absensi untuk siswa di kelas Anda.');
        }

        $this->attendanceService->recordOrUpdateManual(
            student: $student,
            date: $data['date'],
            status: AttendanceStatus::from($data['status']),
            notes: $data['notes'] ?? null,
            actorUserId: $user->id,
        );

        return back()->with('success', "Status {$student->name} berhasil dicatat.");
    }

    public function update(UpdateAttendanceRequest $request, Attendance $attendance): RedirectResponse
    {
        Gate::authorize('correct', $attendance);

        $data = $request->validated();

        $this->attendanceService->recordOrUpdateManual(
            student: $attendance->student,
            date: $attendance->date->toDateString(),
            status: AttendanceStatus::from($data['status']),
            notes: $data['notes'] ?? null,
            actorUserId: $request->user()->id,
        );

        return back()->with('success', 'Status absensi berhasil dikoreksi.');
    }
}
