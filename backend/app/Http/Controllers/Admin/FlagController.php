<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceFlag;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FlagController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $status = $request->query('status', 'pending');

        $query = AttendanceFlag::with(['attendance.student.schoolClass', 'device', 'reviewer'])
            ->latest();

        if ($user->isWaliKelas()) {
            $classIds = $user->classes()->pluck('id');
            $query->whereHas('attendance.student', fn ($q) => $q->whereIn('class_id', $classIds));
        }

        if ($status !== 'all') {
            $query->where('review_status', $status);
        }

        return Inertia::render('Flags/Index', [
            'flags'  => $query->paginate(20)->withQueryString(),
            'filter' => $status,
        ]);
    }

    public function update(Request $request, AttendanceFlag $flag): RedirectResponse
    {
        $user = $request->user();

        if ($user->isWaliKelas()) {
            $classId = $flag->attendance?->student?->class_id;
            if (! $classId || ! $user->classes()->where('id', $classId)->exists()) {
                abort(403, 'Anda tidak berhak menindaklanjuti flag kelas lain.');
            }
        }

        $data = $request->validate([
            'review_status' => ['required', Rule::in(['resolved', 'dismissed', 'pending'])],
        ]);

        $flag->update([
            'review_status' => $data['review_status'],
            'reviewed_by'   => $request->user()->id,
            'reviewed_at'   => now(),
        ]);

        return back()->with('success', 'Status flag anomali diperbarui.');
    }
}
