<?php

namespace App\Http\Controllers;

use App\Http\Requests\ScanRequest;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ScanController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendanceService,
    ) {}

    public function index(): Response
    {
        $recentScans = Attendance::with('student.schoolClass')
            ->whereDate('date', Carbon::today())
            ->where('source', 'scan')
            ->latest()
            ->limit(25)
            ->get();

        return Inertia::render('Scan/Index', [
            'recentScans' => $recentScans,
        ]);
    }

    public function store(ScanRequest $request): JsonResponse|RedirectResponse
    {
        $result = $this->attendanceService->processScan(
            payload: $request->validated(),
            operatorUserId: $request->user()->id,
        );

        if ($request->expectsJson()) {
            return response()->json($result, $result['success'] ? 200 : 422);
        }

        if (! $result['success']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', $result['message']);
    }

    public function syncOffline(\Illuminate\Http\Request $request): JsonResponse
    {
        $data = $request->validate([
            'scans'              => ['required', 'array', 'min:1', 'max:100'],
            'scans.*.qr_token'   => ['nullable', 'string', 'max:100'],
            'scans.*.nis'        => ['nullable', 'string', 'max:30'],
            'scans.*.scanned_at' => ['required', 'date'],
        ]);

        $synced = 0;
        $failed = 0;
        $results = [];

        foreach ($data['scans'] as $item) {
            $res = $this->attendanceService->processScan(
                payload: [
                    'qr_token' => $item['qr_token'] ?? null,
                    'nis'      => $item['nis'] ?? null,
                ],
                operatorUserId: $request->user()->id,
                now: Carbon::parse($item['scanned_at']),
            );

            if ($res['success']) {
                $synced++;
            } else {
                $failed++;
            }

            $results[] = [
                'success' => $res['success'],
                'message' => $res['message'],
            ];
        }

        return response()->json([
            'synced'  => $synced,
            'failed'  => $failed,
            'results' => $results,
        ]);
    }
}
