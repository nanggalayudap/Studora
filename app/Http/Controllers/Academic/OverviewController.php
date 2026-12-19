<?php

namespace App\Http\Controllers\Academic;

use App\Http\Controllers\Controller;
use App\Models\Semester;
use App\Services\Academic\AcademicSummaryService;
use App\Services\Academic\GpaCalculatorService;
use Illuminate\View\View;

class OverviewController extends Controller
{
    public function __invoke(
        AcademicSummaryService $summaryService,
        GpaCalculatorService $gpaCalculator,
    ): View {
        $summary = $summaryService->dashboardSummary();
        $cumulative = $gpaCalculator->calculateCumulativeGpa();

        $semesters = Semester::query()
            ->with(['courses.grade'])
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->orderByDesc('id')
            ->get()
            ->map(function (Semester $semester) use ($gpaCalculator): array {
                $ipsData = $gpaCalculator->calculateSemesterIps($semester);

                return [
                    'semester' => $semester,
                    'total_courses' => $semester->courses->count(),
                    'total_credits' => (int) $semester->courses->sum('credits'),
                    'ips' => $ipsData['ips'],
                    'counted_credits' => $ipsData['counted_credits'],
                ];
            });

        $activeCourses = $summary['active_semester']
            ? $summary['active_semester']->courses()->with(['grade', 'schedules'])->orderBy('name')->get()
            : collect();

        return view('academic.overview', [
            'summary' => $summary,
            'cumulative' => $cumulative,
            'semesters' => $semesters,
            'activeCourses' => $activeCourses,
        ]);
    }
}
