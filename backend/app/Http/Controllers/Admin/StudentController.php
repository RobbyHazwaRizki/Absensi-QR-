<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\SchoolClass;
use App\Models\Student;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class StudentController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Student::class);

        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $classId = $request->query('class_id');
        $status = $request->query('status');

        $classesQuery = SchoolClass::with('academicYear')->orderBy('name');
        $studentsQuery = Student::with('schoolClass')->orderBy('name');

        if ($user->isWaliKelas()) {
            $classIds = $user->classes()->pluck('id');
            $classesQuery->whereIn('id', $classIds);
            $studentsQuery->whereIn('class_id', $classIds);
        }

        if ($search !== '') {
            $term = '%'.mb_strtolower($search).'%';
            $studentsQuery->where(function ($q) use ($term) {
                $q->whereRaw('LOWER(nis) LIKE ?', [$term])
                    ->orWhereRaw('LOWER(name) LIKE ?', [$term]);
            });
        }

        if ($classId) {
            $studentsQuery->where('class_id', $classId);
        }

        if ($status === 'active') {
            $studentsQuery->where('is_active', true);
        } elseif ($status === 'inactive') {
            $studentsQuery->where('is_active', false);
        }

        return Inertia::render('Students/Index', [
            'students' => $studentsQuery->paginate(15)->withQueryString(),
            'classes'  => $classesQuery->get(),
            'filters'  => [
                'search'   => $search,
                'class_id' => $classId ? (int) $classId : null,
                'status'   => $status,
            ],
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Student::class);

        return Inertia::render('Students/Create', [
            'classes' => SchoolClass::with('academicYear')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('photo')) {
            $data['photo_path'] = Storage::disk('local')->putFile('students', $request->file('photo'));
        }

        unset($data['photo']);
        $data['is_active'] = $data['is_active'] ?? true;

        Student::create($data);

        return redirect()
            ->route('students.index')
            ->with('success', 'Data siswa berhasil ditambahkan.');
    }

    public function show(Student $student): Response
    {
        Gate::authorize('view', $student);

        $student->load([
            'schoolClass.academicYear',
            'attendances' => fn ($q) => $q->latest('date')->limit(10),
        ]);

        $qrSvg = (string) QrCode::format('svg')->size(200)->margin(1)->generate($student->qr_token);
        $consents = \App\Models\Consent::where('student_id', $student->id)
            ->whereNull('revoked_at')
            ->get(['id', 'type', 'granted_by', 'granted_at']);

        return Inertia::render('Students/Show', [
            'student'  => $student,
            'qrSvg'    => $qrSvg,
            'consents' => $consents,
        ]);
    }

    public function edit(Student $student): Response
    {
        Gate::authorize('update', $student);

        return Inertia::render('Students/Edit', [
            'student' => $student->load('schoolClass'),
            'classes' => SchoolClass::with('academicYear')->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('photo')) {
            if ($student->photo_path && Storage::disk('local')->exists($student->photo_path)) {
                Storage::disk('local')->delete($student->photo_path);
            }
            $data['photo_path'] = Storage::disk('local')->putFile('students', $request->file('photo'));
        }

        unset($data['photo']);
        $student->update($data);

        return redirect()
            ->route('students.index')
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Student $student): RedirectResponse
    {
        Gate::authorize('delete', $student);

        if ($student->photo_path && Storage::disk('local')->exists($student->photo_path)) {
            Storage::disk('local')->delete($student->photo_path);
        }

        $student->delete();

        return redirect()
            ->route('students.index')
            ->with('success', 'Data siswa berhasil dihapus.');
    }

    public function photo(Student $student): BinaryFileResponse
    {
        Gate::authorize('view', $student);

        if (! $student->photo_path || ! Storage::disk('local')->exists($student->photo_path)) {
            abort(404, 'Foto siswa tidak ditemukan.');
        }

        $fullPath = Storage::disk('local')->path($student->photo_path);
        $headers = [];
        if (str_ends_with(strtolower($fullPath), '.svg')) {
            $headers['Content-Type'] = 'image/svg+xml';
        }

        return response()->file($fullPath, $headers);
    }

    public function uploadPhoto(Request $request, Student $student): RedirectResponse
    {
        Gate::authorize('update', $student);

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($student->photo_path && Storage::disk('local')->exists($student->photo_path)) {
            Storage::disk('local')->delete($student->photo_path);
        }

        $student->update([
            'photo_path' => Storage::disk('local')->putFile('students', $request->file('photo')),
        ]);

        return back()->with('success', 'Foto siswa berhasil diperbarui.');
    }

    public function import(Request $request): RedirectResponse
    {
        Gate::authorize('create', Student::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $path = $request->file('file')->getRealPath();
        $handle = fopen($path, 'r');

        if (! $handle) {
            return back()->with('error', 'File CSV tidak dapat dibaca.');
        }

        $classes = SchoolClass::all()->keyBy(fn ($c) => mb_strtolower(trim($c->name)));
        $header = null;
        $imported = 0;
        $skipped = 0;

        DB::transaction(function () use ($handle, $classes, &$header, &$imported, &$skipped) {
            while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                if ($row === [null] || count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                if ($header === null) {
                    $header = array_map(fn ($h) => mb_strtolower(trim((string) $h)), $row);
                    continue;
                }

                $normalizedRow = array_slice(array_pad($row, count($header), null), 0, count($header));
                $record = array_combine($header, $normalizedRow);
                $nis = trim((string) ($record['nis'] ?? ''));
                $name = trim((string) ($record['name'] ?? $record['nama'] ?? ''));
                $className = mb_strtolower(trim((string) ($record['class_name'] ?? $record['kelas'] ?? '')));
                $parentEmail = trim((string) ($record['parent_email'] ?? $record['email_orang_tua'] ?? ''));

                if ($nis === '' || $name === '' || ! isset($classes[$className])) {
                    $skipped++;
                    continue;
                }

                Student::updateOrCreate(
                    ['nis' => $nis],
                    [
                        'name'         => $name,
                        'class_id'     => $classes[$className]->id,
                        'parent_email' => $parentEmail !== '' ? $parentEmail : null,
                        'is_active'    => true,
                    ]
                );

                $imported++;
            }
        });

        fclose($handle);

        $message = "Impor selesai: {$imported} siswa berhasil diproses";
        if ($skipped > 0) {
            $message .= ", {$skipped} baris dilewati (data tidak lengkap atau kelas tidak ditemukan)";
        }

        return back()->with('success', $message.'.');
    }

    public function regenerateQr(Student $student): RedirectResponse
    {
        Gate::authorize('update', $student);

        $student->regenerateQrToken();

        return back()->with('success', "Token QR untuk {$student->name} berhasil diperbarui.");
    }

    public function cardsPdf(Request $request): HttpResponse
    {
        Gate::authorize('viewAny', Student::class);

        $classId = $request->query('kelas') ?? $request->query('class_id');
        $studentId = $request->query('student_id');

        $query = Student::with('schoolClass')->active()->orderBy('name');

        if ($classId) {
            $query->where('class_id', $classId);
        }

        if ($studentId) {
            $query->where('id', $studentId);
        }

        $cards = $query->get()->map(function (Student $student) {
            $qrSvg = (string) QrCode::format('svg')->size(110)->margin(1)->generate($student->qr_token);

            $photoDataUri = null;
            if ($student->photo_path && Storage::disk('local')->exists($student->photo_path)) {
                $fullPath = Storage::disk('local')->path($student->photo_path);
                $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
                $mime = match ($ext) {
                    'svg'   => 'image/svg+xml',
                    'png'   => 'image/png',
                    'webp'  => 'image/webp',
                    default => 'image/jpeg',
                };
                $photoDataUri = 'data:'.$mime.';base64,'.base64_encode(file_get_contents($fullPath));
            }

            return [
                'student'    => $student,
                'qr_data_uri' => 'data:image/svg+xml;base64,'.base64_encode($qrSvg),
                'photo_uri'  => $photoDataUri,
            ];
        });

        $pdf = Pdf::loadView('pdf.student-cards', [
            'cards' => $cards,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('kartu-siswa.pdf');
    }
}
