<?php

namespace App\Http\Controllers\Practicum;

use App\Http\Controllers\Controller;
use App\Models\AdjustmentRun;
use App\Models\PracticumClass;
use App\Services\Practicum\GradeAdjustmentService;
use App\Services\Practicum\GradingConfigurationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdjustmentController extends Controller
{
    public function index(
        Request $request,
        GradingConfigurationService $gradingService,
    ): View {
        $classes = PracticumClass::query()
            ->with(['subject.period'])
            ->orderByDesc('id')
            ->get();

        $selectedClassId = $request->filled('class_id')
            ? $request->integer('class_id')
            : $classes->first()?->id;

        $selectedClass = $selectedClassId
            ? PracticumClass::query()->with(['subject.period'])->find($selectedClassId)
            : null;

        $runs = $selectedClass
            ? AdjustmentRun::query()
                ->where('practicum_class_id', $selectedClass->id)
                ->with(['configuration', 'results.enrollment.practicant'])
                ->orderByDesc('id')
                ->get()
            : collect();

        $selectedRunId = $request->filled('run_id') ? $request->integer('run_id') : $runs->first()?->id;
        $selectedRun = $selectedRunId ? $runs->firstWhere('id', $selectedRunId) : $runs->first();

        $computed = $selectedClass ? $gradingService->computeClassGrades($selectedClass) : null;

        $sortedResults = $selectedRun
            ? $selectedRun->results->sortBy(fn ($r): string => $r->enrollment->practicant->nim)->values()
            : collect();

        return view('practicum.adjustments.index', [
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'runs' => $runs,
            'selectedRun' => $selectedRun,
            'sortedResults' => $sortedResults,
            'computed' => $computed,
        ]);
    }

    public function simulate(
        Request $request,
        PracticumClass $practicumClass,
        GradeAdjustmentService $adjustmentService,
        GradingConfigurationService $gradingService,
    ): RedirectResponse {
        $validated = $request->validate([
            'method' => ['required', 'string', Rule::in(['fixed', 'proportional'])],
            'parameter_value' => ['required', 'numeric', 'min:0', 'max:100'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $activeConfig = $gradingService->activeConfiguration($practicumClass);

        try {
            $run = $adjustmentService->createSimulation(
                class: $practicumClass,
                configuration: $activeConfig,
                method: $validated['method'],
                parameter: (float) $validated['parameter_value'],
                reason: $validated['reason'] ?? null,
            );
        } catch (ValidationException $e) {
            return Redirect::back()->withInput()->withErrors($e->errors());
        }

        return Redirect::route('practicum.adjustments', [
            'class_id' => $practicumClass->id,
            'run_id' => $run->id,
        ])->with('status', 'Simulasi penyesuaian nilai berhasil dibuat tanpa mengubah nilai asli.');
    }

    public function apply(
        AdjustmentRun $adjustmentRun,
        GradeAdjustmentService $adjustmentService,
    ): RedirectResponse {
        $applied = $adjustmentService->applyRun($adjustmentRun);

        return Redirect::route('practicum.adjustments', [
            'class_id' => $applied->practicum_class_id,
            'run_id' => $applied->id,
        ])->with('status', 'Penyesuaian nilai berhasil diterapkan. Nilai asli tetap tersimpan utuh.');
    }
}
