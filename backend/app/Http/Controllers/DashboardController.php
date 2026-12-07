<?php

namespace App\Http\Controllers;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $today = Carbon::today();
        $todayDate = $today->toDateString();

        $studentQuery = Student::active();

        if ($user->isWaliKelas()) {
            $classIds = $user->classes()->pluck('id');
            $studentQuery->whereIn('class_id', $classIds);
        }

        $studentIds = $studentQuery->pluck('id');
        $totalStudents = $studentIds->count();

        $counts = Attendance::whereIn('student_id', $studentIds)
            ->whereDate('date', $todayDate)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $hadir = (int) ($counts[AttendanceStatus::Hadir->value] ?? 0);
        $terlambat = (int) ($counts[AttendanceStatus::Terlambat->value] ?? 0);
        $alpa = (int) ($counts[AttendanceStatus::Alpa->value] ?? 0);
        $izin = (int) ($counts[AttendanceStatus::Izin->value] ?? 0);
        $sakit = (int) ($counts[AttendanceStatus::Sakit->value] ?? 0);

        $attended = $hadir + $terlambat;
        $persentaseHadir = $totalStudents > 0
            ? round(($attended / $totalStudents) * 100, 1)
            : 0;

        // 7-day trend
        $trend = collect(range(6, 0))->map(function (int $daysAgo) use ($studentIds) {
            $d = Carbon::today()->subDays($daysAgo);
            $dayCounts = Attendance::whereIn('student_id', $studentIds)
                ->whereDate('date', $d->toDateString())
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            return [
                'date'      => $d->toDateString(),
                'label'     => $d->locale('id')->translatedFormat('d M'),
                'hadir'     => (int) ($dayCounts[AttendanceStatus::Hadir->value] ?? 0),
                'terlambat' => (int) ($dayCounts[AttendanceStatus::Terlambat->value] ?? 0),
                'alpa'      => (int) ($dayCounts[AttendanceStatus::Alpa->value] ?? 0),
            ];
        })->values();

        return Inertia::render('Dashboard/Index', [
            'stats' => [
                'hadir'            => $hadir,
                'terlambat'        => $terlambat,
                'alpa'             => $alpa,
                'izin_sakit'       => $izin + $sakit,
                'total_siswa'      => $totalStudents,
                'persentase_hadir' => $persentaseHadir,
            ],
            'trend' => $trend,
            'today' => $today->locale('id')->translatedFormat('l, d F Y'),
        ]);
    }
}
