<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Consent;
use App\Models\Student;
use App\Models\StudentBiometric;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ConsentController extends Controller
{
    public function store(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'type'       => ['required', Rule::in(['face', 'webauthn'])],
            'granted_by' => ['required', 'string', 'max:255'],
            'template'   => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($student, $data) {
            $consent = Consent::create([
                'student_id' => $student->id,
                'type'       => $data['type'],
                'granted_by' => $data['granted_by'],
                'granted_at' => now(),
            ]);

            if (! empty($data['template'])) {
                StudentBiometric::create([
                    'student_id'         => $student->id,
                    'type'               => $data['type'],
                    'encrypted_template' => $data['template'],
                    'consent_id'         => $consent->id,
                ]);
            }
        });

        return back()->with('success', 'Persetujuan biometrik berhasil dicatat.');
    }

    public function revoke(Request $request, Student $student): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['face', 'webauthn'])],
        ]);

        DB::transaction(function () use ($student, $data) {
            Consent::where('student_id', $student->id)
                ->where('type', $data['type'])
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            StudentBiometric::where('student_id', $student->id)
                ->where('type', $data['type'])
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);
        });

        return back()->with('success', 'Persetujuan dan template biometrik berhasil dicabut.');
    }
}
