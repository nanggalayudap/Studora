<?php

namespace App\Http\Controllers\Practicum;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\GradeConfiguration;
use App\Models\GradeScale;
use App\Models\PracticumClass;
use App\Services\Practicum\GradingConfigurationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GradingController extends Controller
{
    public function index(Request $request, GradingConfigurationService $gradingService): View
    {
        $classes = PracticumClass::query()
            ->with(['subject.period'])
            ->orderByDesc('id')
            ->get();

        $selectedClassId = $request->filled('class_id')
            ? $request->integer('class_id')
            : $classes->first()?->id;

        $selectedClass = $selectedClassId
            ? PracticumClass::query()
                ->with(['subject.period', 'gradeConfigurations.weights.assessment'])
                ->find($selectedClassId)
            : null;

        $eligibleAssessments = $selectedClass
            ? Assessment::query()
                ->where('practicum_class_id', $selectedClass->id)
                ->where('status', 'active')
                ->where('included_in_final', true)
                ->with('module')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
            : collect();

        $computed = $selectedClass
            ? $gradingService->computeClassGrades($selectedClass)
            : null;

        $gradeScales = GradeScale::query()->orderByDesc('is_default')->orderBy('name')->get();

        return view('practicum.grading.index', [
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'eligibleAssessments' => $eligibleAssessments,
            'computed' => $computed,
            'gradeScales' => $gradeScales,
        ]);
    }

    public function storeConfiguration(
        Request $request,
        PracticumClass $practicumClass,
        GradingConfigurationService $gradingService,
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'weights' => ['required', 'array'],
        ]);

        try {
            $gradingService->createConfigurationVersion(
                class: $practicumClass,
                name: $validated['name'],
                weightsByAssessmentId: $validated['weights'],
            );
        } catch (ValidationException $e) {
            return Redirect::back()->withInput()->withErrors($e->errors());
        }

        return Redirect::route('practicum.grading', ['class_id' => $practicumClass->id])
            ->with('status', 'Versi konfigurasi bobot baru berhasil disimpan dan diaktifkan.');
    }

    public function activateConfiguration(
        GradeConfiguration $configuration,
        GradingConfigurationService $gradingService,
    ): RedirectResponse {
        $gradingService->activateConfiguration($configuration);

        return Redirect::route('practicum.grading', ['class_id' => $configuration->practicum_class_id])
            ->with('status', "Konfigurasi \"{$configuration->name}\" (v{$configuration->version}) diaktifkan.");
    }

    public function finalize(
        Request $request,
        PracticumClass $practicumClass,
        GradingConfigurationService $gradingService,
    ): RedirectResponse {
        $validated = $request->validate([
            'grade_configuration_id' => ['required', 'integer', 'exists:grade_configurations,id'],
            'grade_scale_id' => ['nullable', 'integer', 'exists:grade_scales,id'],
        ]);

        $config = GradeConfiguration::query()->findOrFail((int) $validated['grade_configuration_id']);
        $scale = ! empty($validated['grade_scale_id'])
            ? GradeScale::query()->find((int) $validated['grade_scale_id'])
            : null;

        try {
            $count = $gradingService->finalizeGrades($practicumClass, $config, $scale);
        } catch (ValidationException $e) {
            return Redirect::back()->withErrors($e->errors());
        }

        return Redirect::route('practicum.grading', ['class_id' => $practicumClass->id])
            ->with('status', "Nilai akhir {$count} praktikan berhasil difinalisasi (snapshot tersimpan).");
    }
}
