<?php

namespace App\Http\Controllers\Practicum;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\Module;
use App\Models\PracticumClass;
use App\Models\PracticumPeriod;
use App\Models\PracticumSubject;
use App\Services\Practicum\PracticumExportService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ExportController extends Controller
{
    public function index(Request $request, PracticumExportService $exportService): View
    {
        $periods = PracticumPeriod::query()
            ->orderByRaw("CASE status WHEN 'active' THEN 1 WHEN 'planned' THEN 2 ELSE 3 END")
            ->orderByDesc('academic_year')
            ->get();

        $selectedPeriodId = $request->filled('period_id') ? $request->integer('period_id') : null;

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

        $selectedClassId = $request->filled('class_id')
            ? $request->integer('class_id')
            : $classes->first()?->id;

        $selectedClass = $selectedClassId ? PracticumClass::query()->with(['subject.period'])->find($selectedClassId) : null;

        $modules = $selectedClass
            ? Module::query()->where('practicum_class_id', $selectedClass->id)->orderBy('sort_order')->orderBy('module_number')->get()
            : collect();

        $filters = [
            'report_type' => (string) $request->input('report_type', 'all_scores'),
            'module_id' => $request->filled('module_id') ? $request->integer('module_id') : null,
            'assessment_type' => $request->filled('assessment_type') ? (string) $request->input('assessment_type') : null,
            'completion_status' => (string) $request->input('completion_status', 'all'),
            'score_type' => (string) $request->input('score_type', 'original'),
            'include_letter' => $request->boolean('include_letter', true),
        ];

        $preview = $selectedClass ? $exportService->buildDataset($selectedClass, $filters) : null;

        return view('practicum.exports.index', [
            'periods' => $periods,
            'subjects' => $subjects,
            'classes' => $classes,
            'modules' => $modules,
            'selectedPeriodId' => $selectedPeriodId,
            'selectedSubjectId' => $selectedSubjectId,
            'selectedClass' => $selectedClass,
            'filters' => $filters,
            'reportTypes' => PracticumExportService::reportTypes(),
            'assessmentTypes' => Assessment::typeOptions(),
            'preview' => $preview,
        ]);
    }

    public function download(Request $request, PracticumExportService $exportService): Response
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:practicum_classes,id'],
            'report_type' => ['required', 'string', Rule::in(array_keys(PracticumExportService::reportTypes()))],
            'format' => ['required', 'string', Rule::in(['xlsx', 'csv', 'pdf'])],
            'module_id' => ['nullable', 'integer', 'exists:modules,id'],
            'assessment_type' => ['nullable', 'string', Rule::in(array_keys(Assessment::typeOptions()))],
            'completion_status' => ['nullable', 'string', Rule::in(['all', 'complete', 'incomplete'])],
            'score_type' => ['nullable', 'string', Rule::in(['original', 'adjusted'])],
            'include_letter' => ['nullable', 'boolean'],
        ]);

        $class = PracticumClass::query()->with(['subject.period'])->findOrFail((int) $validated['class_id']);

        $dataset = $exportService->buildDataset($class, [
            'report_type' => $validated['report_type'],
            'module_id' => $validated['module_id'] ?? null,
            'assessment_type' => $validated['assessment_type'] ?? null,
            'completion_status' => $validated['completion_status'] ?? 'all',
            'score_type' => $validated['score_type'] ?? 'original',
            'include_letter' => $request->boolean('include_letter', true),
        ]);

        return match ($validated['format']) {
            'xlsx' => $exportService->downloadXlsx($dataset),
            'csv' => $exportService->downloadCsv($dataset),
            'pdf' => $exportService->downloadPdf($dataset),
        };
    }
}
