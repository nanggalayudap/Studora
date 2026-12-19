<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Academic\StoreSemesterRequest;
use App\Models\ActivityLog;
use App\Models\Semester;
use App\Services\Academic\GpaCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class SemesterController extends Controller
{
    public function index(GpaCalculatorService $gpaCalculator): View
    {
        $semesters = Semester::query()
            ->withCount('courses')
            ->withSum('courses', 'credits')
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->orderByDesc('id')
            ->get()
            ->map(function (Semester $semester) use ($gpaCalculator): array {
                return [
                    'model' => $semester,
                    'ips' => $gpaCalculator->calculateSemesterIps($semester),
                ];
            });

        return view('academic.semesters.index', [
            'semesters' => $semesters,
        ]);
    }

    public function store(StoreSemesterRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $makeActive = $request->boolean('is_active');

        DB::transaction(function () use ($validated, $makeActive): void {
            if ($makeActive) {
                Semester::query()->where('is_active', true)->update([
                    'is_active' => false,
                    'status' => 'inactive',
                ]);
            }

            $semester = Semester::query()->create([
                'name' => $validated['name'],
                'academic_year' => $validated['academic_year'],
                'semester_type' => $validated['semester_type'],
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'is_active' => $makeActive,
                'status' => $makeActive ? 'active' : 'planned',
            ]);

            ActivityLog::record(
                action: 'semester.created',
                description: "Semester \"{$semester->name}\" ({$semester->academic_year}) ditambahkan.",
                entityType: 'semester',
                entityId: $semester->id,
            );
        });

        return Redirect::route('academic.semesters')->with('status', 'Semester berhasil ditambahkan.');
    }

    public function update(StoreSemesterRequest $request, Semester $semester): RedirectResponse
    {
        $validated = $request->validated();
        $makeActive = $request->boolean('is_active');

        DB::transaction(function () use ($semester, $validated, $makeActive): void {
            if ($makeActive) {
                Semester::query()
                    ->where('id', '!=', $semester->id)
                    ->where('is_active', true)
                    ->update([
                        'is_active' => false,
                        'status' => 'inactive',
                    ]);
            }

            $semester->update([
                'name' => $validated['name'],
                'academic_year' => $validated['academic_year'],
                'semester_type' => $validated['semester_type'],
                'start_date' => $validated['start_date'] ?? null,
                'end_date' => $validated['end_date'] ?? null,
                'is_active' => $makeActive,
                'status' => $makeActive ? 'active' : ($semester->status === 'archived' ? 'archived' : 'inactive'),
            ]);

            ActivityLog::record(
                action: 'semester.updated',
                description: "Semester \"{$semester->name}\" diperbarui.",
                entityType: 'semester',
                entityId: $semester->id,
            );
        });

        return Redirect::route('academic.semesters')->with('status', 'Semester berhasil diperbarui.');
    }

    public function activate(Semester $semester): RedirectResponse
    {
        DB::transaction(function () use ($semester): void {
            Semester::query()
                ->where('id', '!=', $semester->id)
                ->where('is_active', true)
                ->update([
                    'is_active' => false,
                    'status' => 'inactive',
                ]);

            $semester->update([
                'is_active' => true,
                'status' => 'active',
            ]);

            ActivityLog::record(
                action: 'semester.activated',
                description: "Semester \"{$semester->name}\" ditetapkan sebagai semester aktif.",
                entityType: 'semester',
                entityId: $semester->id,
            );
        });

        return Redirect::route('academic.semesters')->with('status', "Semester \"{$semester->name}\" kini aktif.");
    }

    public function archive(Semester $semester): RedirectResponse
    {
        DB::transaction(function () use ($semester): void {
            $semester->update([
                'is_active' => false,
                'status' => 'archived',
            ]);

            ActivityLog::record(
                action: 'semester.archived',
                description: "Semester \"{$semester->name}\" diarsipkan.",
                entityType: 'semester',
                entityId: $semester->id,
            );
        });

        return Redirect::route('academic.semesters')->with('status', "Semester \"{$semester->name}\" berhasil diarsipkan.");
    }

    public function destroy(Semester $semester): RedirectResponse
    {
        $name = $semester->name;

        DB::transaction(function () use ($semester, $name): void {
            $semester->delete();

            ActivityLog::record(
                action: 'semester.deleted',
                description: "Semester \"{$name}\" dihapus.",
                entityType: 'semester',
            );
        });

        return Redirect::route('academic.semesters')->with('status', "Semester \"{$name}\" dihapus.");
    }
}
