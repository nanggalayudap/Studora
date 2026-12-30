<?php

namespace App\Http\Controllers\Practicum;

use App\Http\Controllers\Controller;
use App\Http\Requests\Practicum\StoreClassRequest;
use App\Models\ActivityLog;
use App\Models\Enrollment;
use App\Models\Practicant;
use App\Models\PracticumClass;
use App\Models\PracticumPeriod;
use App\Models\PracticumSubject;
use App\Services\Practicum\ScoreEntryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ClassController extends Controller
{
    public function index(Request $request): View
    {
        $periods = PracticumPeriod::query()
            ->orderByRaw("CASE status WHEN 'active' THEN 1 WHEN 'planned' THEN 2 ELSE 3 END")
            ->orderByDesc('academic_year')
            ->get();

        $activePeriod = $periods->firstWhere('status', 'active');
        $selectedPeriodId = $request->filled('period_id')
            ? $request->integer('period_id')
            : ($request->has('period_id') ? null : $activePeriod?->id);

        $subjects = PracticumSubject::query()
            ->with('period')
            ->when($selectedPeriodId, fn ($q) => $q->where('practicum_period_id', $selectedPeriodId))
            ->orderBy('name')
            ->get();

        $selectedSubjectId = $request->filled('subject_id') ? $request->integer('subject_id') : null;

        $classes = PracticumClass::query()
            ->with(['subject.period'])
            ->withCount(['enrollments', 'modules', 'assessments'])
            ->when($selectedPeriodId, fn ($q) => $q->whereHas('subject', fn ($sub) => $sub->where('practicum_period_id', $selectedPeriodId)))
            ->when($selectedSubjectId, fn ($q) => $q->where('practicum_subject_id', $selectedSubjectId))
            ->orderBy('name')
            ->get();

        return view('practicum.classes.index', [
            'periods' => $periods,
            'subjects' => $subjects,
            'selectedPeriodId' => $selectedPeriodId,
            'selectedSubjectId' => $selectedSubjectId,
            'classes' => $classes,
        ]);
    }

    public function show(Request $request, PracticumClass $practicumClass): View
    {
        $practicumClass->load(['subject.period']);

        $search = trim((string) $request->input('q', ''));

        $enrollments = Enrollment::query()
            ->where('practicum_class_id', $practicumClass->id)
            ->with('practicant')
            ->when($search !== '', function ($q) use ($search): void {
                $q->whereHas('practicant', function ($p) use ($search): void {
                    $p->where('nim', 'like', "%{$search}%")
                        ->orWhere('full_name', 'like', "%{$search}%");
                });
            })
            ->get()
            ->sortBy(fn (Enrollment $e): string => $e->practicant->nim)
            ->values();

        $enrolledIds = Enrollment::query()
            ->where('practicum_class_id', $practicumClass->id)
            ->pluck('practicant_id');

        $availablePracticants = Practicant::query()
            ->whereNotIn('id', $enrolledIds)
            ->orderBy('nim')
            ->limit(200)
            ->get();

        return view('practicum.classes.show', [
            'practicumClass' => $practicumClass,
            'enrollments' => $enrollments,
            'availablePracticants' => $availablePracticants,
            'search' => $search,
        ]);
    }

    public function store(StoreClassRequest $request): RedirectResponse
    {
        $class = PracticumClass::query()->create($request->validated());

        ActivityLog::record(
            action: 'practicum_class.created',
            description: "Kelas praktikum \"{$class->name}\" ditambahkan.",
            entityType: 'practicum_class',
            entityId: $class->id,
        );

        return Redirect::route('practicum.classes.show', $class)
            ->with('status', 'Kelas praktikum berhasil dibuat.');
    }

    public function update(StoreClassRequest $request, PracticumClass $practicumClass): RedirectResponse
    {
        $practicumClass->update($request->validated());

        ActivityLog::record(
            action: 'practicum_class.updated',
            description: "Kelas praktikum \"{$practicumClass->name}\" diperbarui.",
            entityType: 'practicum_class',
            entityId: $practicumClass->id,
        );

        return Redirect::route('practicum.classes')->with('status', 'Kelas praktikum berhasil diperbarui.');
    }

    public function destroy(PracticumClass $practicumClass): RedirectResponse
    {
        $name = $practicumClass->name;

        DB::transaction(function () use ($practicumClass, $name): void {
            $practicumClass->delete();

            ActivityLog::record(
                action: 'practicum_class.deleted',
                description: "Kelas praktikum \"{$name}\" dihapus.",
                entityType: 'practicum_class',
            );
        });

        return Redirect::route('practicum.classes')->with('status', "Kelas \"{$name}\" dihapus.");
    }

    public function enrollExisting(Request $request, PracticumClass $practicumClass): RedirectResponse
    {
        $validated = $request->validate([
            'practicant_id' => [
                'required',
                'integer',
                'exists:practicants,id',
                Rule::unique('enrollments', 'practicant_id')->where('practicum_class_id', $practicumClass->id),
            ],
        ], [
            'practicant_id.unique' => 'Praktikan ini sudah terdaftar di kelas tersebut.',
        ]);

        Enrollment::query()->create([
            'practicum_class_id' => $practicumClass->id,
            'practicant_id' => (int) $validated['practicant_id'],
            'status' => 'active',
            'enrolled_at' => Carbon::now(),
        ]);

        return Redirect::route('practicum.classes.show', $practicumClass)
            ->with('status', 'Praktikan berhasil didaftarkan ke kelas.');
    }

    public function enrollManual(Request $request, PracticumClass $practicumClass): RedirectResponse
    {
        $request->merge([
            'nim' => strtoupper(trim((string) $request->input('nim'))),
            'full_name' => trim((string) $request->input('full_name')),
        ]);

        $validated = $request->validate([
            'nim' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9.\-_\/]+$/'],
            'full_name' => ['required', 'string', 'min:2', 'max:255'],
        ]);

        $alreadyEnrolled = false;

        DB::transaction(function () use ($practicumClass, $validated, &$alreadyEnrolled): void {
            $practicant = Practicant::query()->where('nim', $validated['nim'])->first();

            if (! $practicant) {
                $practicant = Practicant::query()->create([
                    'nim' => $validated['nim'],
                    'full_name' => $validated['full_name'],
                ]);
            }

            $exists = Enrollment::query()
                ->where('practicum_class_id', $practicumClass->id)
                ->where('practicant_id', $practicant->id)
                ->exists();

            if ($exists) {
                $alreadyEnrolled = true;

                return;
            }

            Enrollment::query()->create([
                'practicum_class_id' => $practicumClass->id,
                'practicant_id' => $practicant->id,
                'status' => 'active',
                'enrolled_at' => Carbon::now(),
            ]);
        });

        if ($alreadyEnrolled) {
            return Redirect::back()->withInput()->withErrors([
                'nim' => "Praktikan dengan NIM {$validated['nim']} sudah terdaftar di kelas ini.",
            ]);
        }

        return Redirect::route('practicum.classes.show', $practicumClass)
            ->with('status', "Praktikan {$validated['nim']} berhasil ditambahkan ke kelas.");
    }

    public function bulkEnroll(
        Request $request,
        PracticumClass $practicumClass,
        ScoreEntryService $scoreService,
    ): RedirectResponse {
        $validated = $request->validate([
            'bulk_rows' => ['required', 'string', 'max:50000'],
        ]);

        $parsed = $scoreService->parseBulkPracticants($validated['bulk_rows']);

        if ($parsed['errors'] !== []) {
            return Redirect::back()->withInput()->withErrors([
                'bulk_rows' => implode(' ', array_slice($parsed['errors'], 0, 5)),
            ]);
        }

        if ($parsed['rows'] === []) {
            return Redirect::back()->withInput()->withErrors([
                'bulk_rows' => 'Tidak ada baris praktikan valid yang ditemukan.',
            ]);
        }

        $enrolledCount = 0;
        $skippedDuplicates = 0;

        DB::transaction(function () use ($parsed, $practicumClass, &$enrolledCount, &$skippedDuplicates): void {
            $now = Carbon::now();

            foreach ($parsed['rows'] as $row) {
                $practicant = Practicant::query()->firstOrCreate(
                    ['nim' => $row['nim']],
                    ['full_name' => $row['full_name']],
                );

                $exists = Enrollment::query()
                    ->where('practicum_class_id', $practicumClass->id)
                    ->where('practicant_id', $practicant->id)
                    ->exists();

                if ($exists) {
                    $skippedDuplicates++;

                    continue;
                }

                Enrollment::query()->create([
                    'practicum_class_id' => $practicumClass->id,
                    'practicant_id' => $practicant->id,
                    'status' => 'active',
                    'enrolled_at' => $now,
                ]);

                $enrolledCount++;
            }

            ActivityLog::record(
                action: 'enrollment.bulk_added',
                description: "{$enrolledCount} praktikan didaftarkan ke kelas \"{$practicumClass->name}\".",
                entityType: 'practicum_class',
                entityId: $practicumClass->id,
            );
        });

        return Redirect::route('practicum.classes.show', $practicumClass)
            ->with('status', "{$enrolledCount} praktikan berhasil didaftarkan".($skippedDuplicates > 0 ? " ({$skippedDuplicates} sudah terdaftar sebelumnya)." : '.'));
    }

    public function updateEnrollmentStatus(Request $request, Enrollment $enrollment): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['active', 'dropped', 'completed'])],
        ]);

        $enrollment->update(['status' => $validated['status']]);

        return Redirect::back()->with('status', 'Status enrollment praktikan diperbarui.');
    }

    public function unenroll(Enrollment $enrollment): RedirectResponse
    {
        $classId = $enrollment->practicum_class_id;
        $nim = $enrollment->practicant->nim;
        $enrollment->delete();

        return Redirect::route('practicum.classes.show', $classId)
            ->with('status', "Praktikan {$nim} dikeluarkan dari kelas.");
    }
}
