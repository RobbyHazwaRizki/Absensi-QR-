<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Exports\AttendanceRecapExport;
use App\Models\Attendance;
use App\Models\SchoolClass;
use App\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        [$from, $to, $classId, $classes, $rows] = $this->buildRecap($request);

        return Inertia::render('Reports/Index', [
            'rows'    => $rows->values(),
            'classes' => $classes,
            'filters' => [
                'from'     => $from,
                'to'       => $to,
                'class_id' => $classId,
            ],
        ]);
    }

    public function export(Request $request): BinaryFileResponse|SymfonyResponse
    {
        $format = strtolower((string) $request->query('format', 'xlsx'));
        [$from, $to, , , $rows] = $this->buildRecap($request);

        $filename = "rekap-absensi-{$from}-{$to}";

        if ($format === 'pdf') {
            $pdf = Pdf::loadView('pdf.attendance-recap', [
                'rows' => $rows,
                'from' => $from,
                'to'   => $to,
            ])->setPaper('a4', 'landscape');

            return $pdf->download("{$filename}.pdf");
        }

        return Excel::download(new AttendanceRecapExport($rows), "{$filename}.xlsx");
    }

    /**
     * @return array{0: string, 1: string, 2: int|null, 3: Collection, 4: Collection}
     */
    private function buildRecap(Request $request): array
    {
        $user = $request->user();
        $rawFrom = (string) ($request->query('from') ?? $request->query('dari') ?? '');
        $rawTo = (string) ($request->query('to') ?? $request->query('sampai') ?? '');

        try {
            $from = $rawFrom !== '' ? Carbon::parse($rawFrom)->toDateString() : Carbon::today()->startOfMonth()->toDateString();
        } catch (\Throwable) {
            $from = Carbon::today()->startOfMonth()->toDateString();
        }

        try {
            $to = $rawTo !== '' ? Carbon::parse($rawTo)->toDateString() : Carbon::today()->toDateString();
        } catch (\Throwable) {
            $to = Carbon::today()->toDateString();
        }
        $classId = $request->query('class_id') ?? $request->query('kelas');
        $classId = $classId ? (int) $classId : null;

        $classesQuery = SchoolClass::orderBy('name');
        $studentsQuery = Student::with('schoolClass')->active()->orderBy('name');

        if ($user->isWaliKelas()) {
            $allowedClassIds = $user->classes()->pluck('id');
            $classesQuery->whereIn('id', $allowedClassIds);
            $studentsQuery->whereIn('class_id', $allowedClassIds);
        }

        if ($classId) {
            $studentsQuery->where('class_id', $classId);
        }

        $students = $studentsQuery->get();
        $studentIds = $students->pluck('id');

        $grouped = Attendance::whereIn('student_id', $studentIds)
            ->whereDate('date', '>=', $from)
            ->whereDate('date', '<=', $to)
            ->selectRaw('student_id, status, count(*) as total')
            ->groupBy('student_id', 'status')
            ->toBase()
            ->get()
            ->groupBy('student_id');

        $rows = $students->map(function (Student $student) use ($grouped) {
            $counts = ($grouped->get($student->id) ?? collect())->pluck('total', 'status');

            $hadir = (int) ($counts[AttendanceStatus::Hadir->value] ?? 0);
            $terlambat = (int) ($counts[AttendanceStatus::Terlambat->value] ?? 0);
            $izin = (int) ($counts[AttendanceStatus::Izin->value] ?? 0);
            $sakit = (int) ($counts[AttendanceStatus::Sakit->value] ?? 0);
            $alpa = (int) ($counts[AttendanceStatus::Alpa->value] ?? 0);

            return [
                'student_id' => $student->id,
                'nis'        => $student->nis,
                'name'       => $student->name,
                'class_name' => $student->schoolClass?->name ?? '-',
                'hadir'      => $hadir,
                'terlambat'  => $terlambat,
                'izin'       => $izin,
                'sakit'      => $sakit,
                'alpa'       => $alpa,
                'total'      => $hadir + $terlambat + $izin + $sakit + $alpa,
            ];
        });

        return [$from, $to, $classId, $classesQuery->get(['id', 'name']), $rows];
    }
}
