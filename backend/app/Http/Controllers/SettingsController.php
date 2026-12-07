<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRule;
use App\Models\Holiday;
use App\Models\SchoolClass;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Settings/Index', [
            'rules'    => AttendanceRule::with('schoolClass')->orderByRaw('class_id IS NOT NULL')->orderBy('id')->get(),
            'holidays' => Holiday::orderByDesc('date')->get(),
            'classes'  => SchoolClass::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $action = $request->input('action', 'save_rule');

        if ($action === 'store_holiday') {
            $data = $request->validate([
                'date'        => ['required', 'date', Rule::unique('holidays', 'date')],
                'description' => ['required', 'string', 'max:255'],
            ]);

            Holiday::create($data);

            return back()->with('success', 'Hari libur berhasil ditambahkan.');
        }

        if ($action === 'delete_holiday') {
            $data = $request->validate([
                'holiday_id' => ['required', 'integer', 'exists:holidays,id'],
            ]);

            Holiday::where('id', $data['holiday_id'])->delete();

            return back()->with('success', 'Hari libur berhasil dihapus.');
        }

        $data = $request->validate([
            'id'         => ['nullable', 'integer', 'exists:attendance_rules,id'],
            'name'       => ['required', 'string', 'max:100'],
            'class_id'   => ['nullable', 'integer', 'exists:classes,id'],
            'start_time' => ['required', 'date_format:H:i'],
            'late_after' => ['required', 'date_format:H:i', 'after:start_time'],
            'is_active'  => ['sometimes', 'boolean'],
        ]);

        $payload = [
            'name'       => $data['name'],
            'class_id'   => $data['class_id'] ?? null,
            'start_time' => $data['start_time'].':00',
            'late_after' => $data['late_after'].':00',
            'is_active'  => (bool) ($data['is_active'] ?? true),
        ];

        if (! empty($data['id'])) {
            AttendanceRule::where('id', $data['id'])->update($payload);
        } else {
            AttendanceRule::create($payload);
        }

        return back()->with('success', 'Aturan waktu absensi berhasil disimpan.');
    }
}
