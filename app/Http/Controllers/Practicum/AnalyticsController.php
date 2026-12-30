<?php

namespace App\Http\Controllers\Practicum;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\Module;
use App\Models\PracticumClass;
use App\Models\PracticumPeriod;
use App\Models\PracticumSubject;
use App\Services\Practicum\PracticumAnalyticsService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __invoke(Request $request, PracticumAnalyticsService $analyticsService): View
    {
        $periods = PracticumPeriod::query()
            ->orderByRaw("CASE status WHEN 'active' THEN 1 WHEN 'planned' THEN 2 ELSE 3 END")
            ->orderByDesc('academic_year')
            ->get();

        $selectedPeriodId = $request->filled('period_id')
            ? $request->integer('period_id')
            : $periods->firstWhere('status', 'active')?->id;

        $subjects = PracticumSubject::query()
            ->when($selectedPeriodId, fn ($q) => $q->where('practicum_period_id', $selectedPeriodId))
            ->orderBy('name')
            ->get();

        $selectedSubjectId = $request->filled('subject_id') ? $request->integer('subject_id') : null;

        $classes = PracticumClass::query()
            ->with(['subject.period'])
            ->when($selectedPeriodId, fn ($q) => $q->whereHas('subject', fn ($sub) => $sub->where('practicum_period_id', $selectedPeriodId)))
            ->when($selectedSubjectId, fn ($q) => $q->where('practicum_subject_id', $selectedSubjectId))
            ->orderBy('name')
            ->get();

        if ($classes->isEmpty()) {
            $classes = PracticumClass::query()->with(['subject.period'])->orderByDesc('id')->get();
        }

        $selectedClassId = $request->filled('class_id')
            ? $request->integer('class_id')
            : $classes->first()?->id;

        $selectedClass = $selectedClassId ? PracticumClass::query()->with(['subject.period'])->find($selectedClassId) : null;

        $moduleId = $request->filled('module_id') ? $request->integer('module_id') : null;
        $assessmentType = $request->filled('assessment_type') ? (string) $request->input('assessment_type') : null;

        $modules = $selectedClass
            ? Module::query()->where('practicum_class_id', $selectedClass->id)->orderBy('sort_order')->orderBy('module_number')->get()
            : collect();

        $analytics = $selectedClass
            ? $analyticsService->classAnalytics($selectedClass, $moduleId, $assessmentType)
            : null;

        return view('practicum.analytics.index', [
            'periods' => $periods,
            'subjects' => $subjects,
            'classes' => $classes,
            'modules' => $modules,
            'selectedPeriodId' => $selectedPeriodId,
            'selectedSubjectId' => $selectedSubjectId,
            'selectedClass' => $selectedClass,
            'selectedModuleId' => $moduleId,
            'selectedAssessmentType' => $assessmentType,
            'assessmentTypes' => Assessment::typeOptions(),
            'analytics' => $analytics,
        ]);
    }
}
