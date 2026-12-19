<?php

namespace App\Services\Academic;

use App\Models\Course;
use App\Models\GradeScale;
use App\Models\Semester;

class GpaCalculatorService
{
    /**
     * Calculate deterministic IPS for a single semester using only final grades.
     *
     * @return array{ips: ?float, counted_credits: int, total_points: float, final_courses_count: int}
     */
    public function calculateSemesterIps(Semester $semester): array
    {
        $courses = Course::query()
            ->where('semester_id', $semester->id)
            ->with('grade')
            ->get();

        return $this->aggregateCourses($courses);
    }

    /**
     * Calculate cumulative IPK across all semesters using only final grades included in GPA.
     *
     * @return array{ipk: ?float, counted_credits: int, total_points: float, final_courses_count: int}
     */
    public function calculateCumulativeGpa(): array
    {
        $courses = Course::query()
            ->with('grade')
            ->get();

        $result = $this->aggregateCourses($courses);

        return [
            'ipk' => $result['ips'],
            'counted_credits' => $result['counted_credits'],
            'total_points' => $result['total_points'],
            'final_courses_count' => $result['final_courses_count'],
        ];
    }

    /**
     * Resolve letter grade and grade point from a configurable grade scale.
     *
     * @return array{letter_grade: ?string, grade_point: ?float}
     */
    public function resolveFromScale(GradeScale $scale, ?float $numericScore, ?string $letterGrade = null): array
    {
        $items = $scale->items()->get();

        if ($numericScore !== null) {
            $matched = $items->first(function ($item) use ($numericScore): bool {
                return $numericScore >= $item->min_score && $numericScore <= $item->max_score;
            });

            if ($matched) {
                return [
                    'letter_grade' => $matched->letter_grade,
                    'grade_point' => (float) $matched->grade_point,
                ];
            }
        }

        if ($letterGrade !== null && trim($letterGrade) !== '') {
            $normalized = strtoupper(trim($letterGrade));
            $matched = $items->first(fn ($item): bool => strtoupper($item->letter_grade) === $normalized);

            if ($matched) {
                return [
                    'letter_grade' => $matched->letter_grade,
                    'grade_point' => (float) $matched->grade_point,
                ];
            }
        }

        return [
            'letter_grade' => $letterGrade !== null && trim($letterGrade) !== '' ? strtoupper(trim($letterGrade)) : null,
            'grade_point' => null,
        ];
    }

    /**
     * Simulate target GPA and projected cumulative GPA deterministically without mutating database state.
     *
     * @param  array<int, array{credits: int, grade_point: float}>  $plannedCourses
     * @return array{
     *     current_ipk: ?float,
     *     current_credits: int,
     *     current_points: float,
     *     planned_credits: int,
     *     planned_ips: ?float,
     *     projected_ipk: ?float,
     *     required_average_ips: ?float,
     *     feasibility: string
     * }
     */
    public function simulateTargetGpa(float $targetGpa, array $plannedCourses, ?float $maxGradePoint = null): array
    {
        $baseline = $this->calculateCumulativeGpa();
        $currentCredits = $baseline['counted_credits'];
        $currentPoints = $baseline['total_points'];

        $plannedCredits = 0;
        $plannedPoints = 0.0;

        foreach ($plannedCourses as $item) {
            $credits = max(0, (int) ($item['credits'] ?? 0));
            $gradePoint = (float) ($item['grade_point'] ?? 0.0);

            if ($credits === 0) {
                continue;
            }

            $plannedCredits += $credits;
            $plannedPoints += $credits * $gradePoint;
        }

        $totalCombinedCredits = $currentCredits + $plannedCredits;
        $plannedIps = $plannedCredits > 0 ? $plannedPoints / $plannedCredits : null;
        $projectedIpk = $totalCombinedCredits > 0 ? ($currentPoints + $plannedPoints) / $totalCombinedCredits : null;
        $requiredAverageIps = $plannedCredits > 0
            ? (($targetGpa * $totalCombinedCredits) - $currentPoints) / $plannedCredits
            : null;

        if ($plannedCredits <= 0) {
            $feasibility = 'no_planned_credits';
        } elseif ($requiredAverageIps <= 0) {
            $feasibility = 'already_guaranteed';
        } elseif ($maxGradePoint !== null && $requiredAverageIps > $maxGradePoint) {
            $feasibility = 'impossible_above_max';
        } else {
            $feasibility = 'achievable';
        }

        return [
            'current_ipk' => $baseline['ipk'],
            'current_credits' => $currentCredits,
            'current_points' => $currentPoints,
            'planned_credits' => $plannedCredits,
            'planned_ips' => $plannedIps,
            'projected_ipk' => $projectedIpk,
            'required_average_ips' => $requiredAverageIps,
            'feasibility' => $feasibility,
        ];
    }

    /**
     * Aggregate courses with final grades without intermediate rounding.
     *
     * @param  iterable<int, Course>  $courses
     * @return array{ips: ?float, counted_credits: int, total_points: float, final_courses_count: int}
     */
    private function aggregateCourses(iterable $courses): array
    {
        $countedCredits = 0;
        $totalPoints = 0.0;
        $finalCoursesCount = 0;

        foreach ($courses as $course) {
            $grade = $course->grade;

            if (! $grade || $grade->status !== 'final' || ! $grade->is_included_in_gpa || $grade->grade_point === null) {
                continue;
            }

            $countedCredits += (int) $course->credits;
            $totalPoints += ((int) $course->credits) * (float) $grade->grade_point;
            $finalCoursesCount++;
        }

        return [
            'ips' => $countedCredits > 0 ? $totalPoints / $countedCredits : null,
            'counted_credits' => $countedCredits,
            'total_points' => $totalPoints,
            'final_courses_count' => $finalCoursesCount,
        ];
    }
}
