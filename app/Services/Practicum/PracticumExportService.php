<?php

namespace App\Services\Practicum;

use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\Enrollment;
use App\Models\GradeScale;
use App\Models\PracticumClass;
use App\Services\Academic\GpaCalculatorService;
use App\Support\Formatters;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Shuchkin\SimpleXLSXGen;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PracticumExportService
{
    public function __construct(
        private readonly GradingConfigurationService $gradingService,
        private readonly PracticumAnalyticsService $analyticsService,
        private readonly GpaCalculatorService $gpaCalculator,
    ) {}

    /**
     * @return array<string, string>
     */
    public static function reportTypes(): array
    {
        return [
            'practicants' => '1. Daftar Praktikan per Kelas',
            'all_scores' => '2. Rekap Seluruh Nilai',
            'module_scores' => '3. Rekap Nilai per Modul',
            'pre_post_test' => '4. Rekap Pretest dan Posttest',
            'uts_uas' => '5. Rekap UTS dan UAS',
            'final_grades' => '6. Nilai Akhir dan Nilai Huruf',
            'ranking' => '7. Ranking Praktikan',
            'analytics' => '8. Statistik dan Analisis Kelas',
            'adjustment_comparison' => '9. Perbandingan Nilai Asli & Penyesuaian',
            'incomplete_scores' => '10. Daftar Nilai Belum Lengkap',
        ];
    }

    /**
     * Build structured dataset strictly scoped to the selected class and filters.
     *
     * @param  array{
     *     report_type: string,
     *     module_id?: ?int,
     *     assessment_type?: ?string,
     *     completion_status?: string,
     *     score_type?: string,
     *     include_letter?: bool
     * }  $filters
     * @return array{
     *     title: string,
     *     subtitle: string,
     *     headers: array<int, string>,
     *     rows: array<int, array<int, string|float|int>>,
     *     filename_base: string,
     *     landscape: bool
     * }
     */
    public function buildDataset(PracticumClass $class, array $filters): array
    {
        $class->loadMissing(['subject.period']);

        $reportType = $filters['report_type'];
        $moduleId = isset($filters['module_id']) && $filters['module_id'] ? (int) $filters['module_id'] : null;
        $assessmentType = $filters['assessment_type'] ?? null;
        $completionStatus = $filters['completion_status'] ?? 'all';
        $scoreType = $filters['score_type'] ?? 'original';
        $includeLetter = (bool) ($filters['include_letter'] ?? true);

        $enrollments = Enrollment::query()
            ->where('practicum_class_id', $class->id)
            ->where('status', 'active')
            ->with('practicant')
            ->get()
            ->sortBy(fn (Enrollment $e): string => $e->practicant->nim)
            ->values();

        $assessmentsQuery = Assessment::query()
            ->where('practicum_class_id', $class->id)
            ->where('status', 'active')
            ->when($moduleId !== null, fn ($q) => $q->where('module_id', $moduleId))
            ->when($assessmentType !== null && $assessmentType !== '', fn ($q) => $q->where('assessment_type', $assessmentType))
            ->with('module')
            ->orderBy('sort_order')
            ->orderBy('id');

        if ($reportType === 'module_scores') {
            $assessmentsQuery->whereNotNull('module_id');
        } elseif ($reportType === 'pre_post_test') {
            $assessmentsQuery->whereIn('assessment_type', ['pretest', 'posttest']);
        } elseif ($reportType === 'uts_uas') {
            $assessmentsQuery->whereIn('assessment_type', ['uts', 'uas']);
        }

        $assessments = $assessmentsQuery->get();

        $scoresByEnrollment = AssessmentScore::query()
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->whereIn('assessment_id', $assessments->pluck('id'))
            ->get()
            ->groupBy('enrollment_id')
            ->map(fn (Collection $items): Collection => $items->keyBy('assessment_id'));

        $reportLabel = self::reportTypes()[$reportType] ?? 'Laporan Praktikum';
        $cleanSlug = Str::slug($reportType.'_'.$class->name.'_'.$class->subject->period->academic_year, '_');

        if ($reportType === 'practicants') {
            $rows = [];
            foreach ($enrollments as $idx => $enrollment) {
                $rows[] = [
                    $idx + 1,
                    $enrollment->practicant->nim,
                    $enrollment->practicant->full_name,
                    $enrollment->statusLabel(),
                ];
            }

            return [
                'title' => 'Daftar Praktikan',
                'subtitle' => "{$class->name} — {$class->subject->name} ({$class->subject->period->name})",
                'headers' => ['No', 'NIM', 'Nama Lengkap', 'Status'],
                'rows' => $rows,
                'filename_base' => "Daftar_Praktikan_{$this->safeFileSlug($class->name)}_{$this->safeFileSlug($class->subject->period->academic_year)}",
                'landscape' => false,
            ];
        }

        if (in_array($reportType, ['all_scores', 'module_scores', 'pre_post_test', 'uts_uas'], true)) {
            $headers = ['No', 'NIM', 'Nama Lengkap'];
            foreach ($assessments as $assessment) {
                $headers[] = $assessment->name;
            }
            $headers[] = 'Kelengkapan';

            $rows = [];
            $rowIndex = 1;

            foreach ($enrollments as $enrollment) {
                $scoreMap = $scoresByEnrollment->get($enrollment->id, collect());
                $filled = 0;
                $cells = [];

                foreach ($assessments as $assessment) {
                    $scoreModel = $scoreMap->get($assessment->id);
                    if ($scoreModel && $scoreModel->score !== null) {
                        $filled++;
                        $cells[] = round((float) $scoreModel->score, 2);
                    } else {
                        $cells[] = '';
                    }
                }

                $isComplete = $assessments->isNotEmpty() && $filled === $assessments->count();

                if ($completionStatus === 'complete' && ! $isComplete) {
                    continue;
                }
                if ($completionStatus === 'incomplete' && $isComplete) {
                    continue;
                }

                $rows[] = array_merge([
                    $rowIndex++,
                    $enrollment->practicant->nim,
                    $enrollment->practicant->full_name,
                ], $cells, [
                    "{$filled}/{$assessments->count()}",
                ]);
            }

            return [
                'title' => $reportLabel,
                'subtitle' => "{$class->name} — {$class->subject->name} ({$class->subject->period->name})",
                'headers' => $headers,
                'rows' => $rows,
                'filename_base' => "Rekap_Nilai_{$this->safeFileSlug($class->name)}_{$this->safeFileSlug($class->subject->period->academic_year)}",
                'landscape' => count($headers) > 6,
            ];
        }

        if ($reportType === 'final_grades') {
            $computed = $this->gradingService->computeClassGrades($class);
            $defaultScale = $includeLetter ? GradeScale::query()->where('is_default', true)->first() : null;

            $headers = ['No', 'NIM', 'Nama Lengkap', 'Nilai Asli', 'Status'];
            if ($scoreType === 'adjusted') {
                $headers = ['No', 'NIM', 'Nama Lengkap', 'Nilai Asli', 'Nilai Penyesuaian', 'Status'];
            }
            if ($includeLetter) {
                $headers[] = 'Nilai Huruf';
            }

            $rows = [];
            $idx = 1;

            foreach ($computed['rows'] as $item) {
                if ($completionStatus === 'complete' && ! $item['is_complete']) {
                    continue;
                }
                if ($completionStatus === 'incomplete' && $item['is_complete']) {
                    continue;
                }

                $raw = $item['finalized_grade'] ? (float) $item['finalized_grade']->raw_final_score : $item['raw_score'];
                $adjusted = $item['adjusted_score'];
                $activeScore = ($scoreType === 'adjusted' && $adjusted !== null) ? $adjusted : $raw;

                $letter = '';
                if ($includeLetter && $activeScore !== null) {
                    if ($scoreType === 'original' && $item['finalized_grade']?->letter_grade) {
                        $letter = $item['finalized_grade']->letter_grade;
                    } elseif ($defaultScale) {
                        $letter = $this->gpaCalculator->resolveFromScale($defaultScale, $activeScore)['letter_grade'] ?? '-';
                    }
                }

                $row = [
                    $idx++,
                    $item['enrollment']->practicant->nim,
                    $item['enrollment']->practicant->full_name,
                    $raw !== null ? round($raw, 2) : '',
                ];

                if ($scoreType === 'adjusted') {
                    $row[] = $adjusted !== null ? round($adjusted, 2) : '';
                }

                $row[] = $item['finalized_grade'] ? 'Final' : ($item['is_complete'] ? 'Lengkap (Belum Final)' : 'Belum Lengkap');

                if ($includeLetter) {
                    $row[] = $letter ?: '-';
                }

                $rows[] = $row;
            }

            return [
                'title' => 'Nilai Akhir Praktikum',
                'subtitle' => "{$class->name} — {$class->subject->name} ({$class->subject->period->name})",
                'headers' => $headers,
                'rows' => $rows,
                'filename_base' => "Nilai_Akhir_{$this->safeFileSlug($class->name)}_{$this->safeFileSlug($class->subject->period->academic_year)}",
                'landscape' => false,
            ];
        }

        if ($reportType === 'ranking') {
            $analytics = $this->analyticsService->classAnalytics($class, $moduleId, $assessmentType);
            $useAdjusted = $scoreType === 'adjusted';

            $rows = [];
            foreach ($analytics['rankings'] as $item) {
                if ($completionStatus === 'complete' && ! $item['is_complete']) {
                    continue;
                }
                if ($completionStatus === 'incomplete' && $item['is_complete']) {
                    continue;
                }

                $rank = $useAdjusted ? ($item['adjusted_rank'] ?? $item['original_rank']) : $item['original_rank'];
                $score = $useAdjusted ? ($item['adjusted_score'] ?? $item['original_score']) : $item['original_score'];

                $rows[] = [
                    $rank ?? '-',
                    $item['enrollment']->practicant->nim,
                    $item['enrollment']->practicant->full_name,
                    $score !== null ? round((float) $score, 2) : '',
                    $item['is_complete'] ? 'Lengkap' : 'Belum Lengkap',
                ];
            }

            return [
                'title' => 'Ranking Praktikan ('.($useAdjusted ? 'Setelah Penyesuaian' : 'Nilai Asli').')',
                'subtitle' => "{$class->name} — {$class->subject->name} ({$class->subject->period->name})",
                'headers' => ['Peringkat', 'NIM', 'Nama Lengkap', 'Nilai', 'Kelengkapan'],
                'rows' => $rows,
                'filename_base' => "Ranking_{$this->safeFileSlug($class->name)}_{$this->safeFileSlug($class->subject->period->academic_year)}",
                'landscape' => false,
            ];
        }

        if ($reportType === 'analytics') {
            $analytics = $this->analyticsService->classAnalytics($class, $moduleId, $assessmentType);
            $stats = $analytics['class_stats'];

            $rows = [
                ['Jumlah Praktikan Dinilai', $stats['count']],
                ['Rata-rata (Mean)', $stats['mean'] !== null ? number_format($stats['mean'], 2) : '-'],
                ['Median', $stats['median'] !== null ? number_format($stats['median'], 2) : '-'],
                ['Nilai Tertinggi (Max)', $stats['max'] !== null ? number_format($stats['max'], 2) : '-'],
                ['Nilai Terendah (Min)', $stats['min'] !== null ? number_format($stats['min'], 2) : '-'],
            ];

            foreach ($analytics['assessment_stats'] as $aStat) {
                $rows[] = [
                    'Rata-rata: '.$aStat['assessment']->name,
                    $aStat['mean'] !== null ? number_format($aStat['mean'], 2)." ({$aStat['filled_count']}/{$aStat['expected_count']})" : '-',
                ];
            }

            return [
                'title' => 'Statistik dan Analisis Kelas',
                'subtitle' => "{$class->name} — {$class->subject->name} ({$class->subject->period->name})",
                'headers' => ['Metrik Statistik', 'Nilai'],
                'rows' => $rows,
                'filename_base' => "Analitik_{$this->safeFileSlug($class->name)}_{$this->safeFileSlug($class->subject->period->academic_year)}",
                'landscape' => false,
            ];
        }

        if ($reportType === 'adjustment_comparison') {
            $computed = $this->gradingService->computeClassGrades($class);
            $applied = $computed['applied_adjustment'];
            $rows = [];
            $idx = 1;

            foreach ($computed['rows'] as $item) {
                $original = $item['finalized_grade'] ? (float) $item['finalized_grade']->raw_final_score : $item['raw_score'];
                $adjusted = $item['adjusted_score'];
                $diff = ($original !== null && $adjusted !== null) ? round($adjusted - $original, 2) : '';

                $rows[] = [
                    $idx++,
                    $item['enrollment']->practicant->nim,
                    $item['enrollment']->practicant->full_name,
                    $original !== null ? round($original, 2) : '',
                    $applied ? $applied->methodLabel() : '-',
                    $applied ? round((float) $applied->parameter_value, 2) : '-',
                    $adjusted !== null ? round($adjusted, 2) : '',
                    $diff,
                ];
            }

            return [
                'title' => 'Perbandingan Nilai Asli & Hasil Penyesuaian',
                'subtitle' => "{$class->name} — {$class->subject->name} ({$class->subject->period->name})",
                'headers' => ['No', 'NIM', 'Nama Lengkap', 'Nilai Asli', 'Metode', 'Parameter', 'Nilai Penyesuaian', 'Selisih'],
                'rows' => $rows,
                'filename_base' => "Perbandingan_Katrol_{$this->safeFileSlug($class->name)}_{$this->safeFileSlug($class->subject->period->academic_year)}",
                'landscape' => true,
            ];
        }

        // Default: incomplete_scores
        $analytics = $this->analyticsService->classAnalytics($class, $moduleId, $assessmentType);
        $rows = [];
        $idx = 1;

        foreach ($analytics['incomplete_practicants'] as $item) {
            $rows[] = [
                $idx++,
                $item['enrollment']->practicant->nim,
                $item['enrollment']->practicant->full_name,
                implode(', ', $item['missing_components']) ?: 'Belum ada konfigurasi bobot / nilai kosong',
            ];
        }

        return [
            'title' => 'Daftar Nilai Belum Lengkap',
            'subtitle' => "{$class->name} — {$class->subject->name} ({$class->subject->period->name})",
            'headers' => ['No', 'NIM', 'Nama Lengkap', 'Komponen Belum Lengkap'],
            'rows' => $rows,
            'filename_base' => "Nilai_Belum_Lengkap_{$this->safeFileSlug($class->name)}_{$this->safeFileSlug($class->subject->period->academic_year)}",
            'landscape' => false,
        ];
    }

    /**
     * Download dataset as XLSX using SimpleXLSXGen (no ext-zip required).
     */
    public function downloadXlsx(array $dataset): Response
    {
        $sheetRows = array_merge(
            [[$dataset['title']], [$dataset['subtitle']], ['Dicetak: '.Formatters::dateTime(Carbon::now())], []],
            [$dataset['headers']],
            $dataset['rows'],
        );

        $xlsx = SimpleXLSXGen::fromArray($sheetRows);
        $binary = (string) $xlsx;
        $filename = $dataset['filename_base'].'.xlsx';

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Stream dataset as UTF-8 BOM CSV for direct spreadsheet compatibility.
     */
    public function downloadCsv(array $dataset): StreamedResponse
    {
        $filename = $dataset['filename_base'].'.csv';

        return response()->streamDownload(function () use ($dataset): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $dataset['headers']);

            foreach ($dataset['rows'] as $row) {
                fputcsv($handle, $row);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    /**
     * Stream formatted PDF report with header, class identity, print date, and page numbers.
     */
    public function downloadPdf(array $dataset): Response
    {
        $pdf = Pdf::loadView('practicum.exports.pdf', [
            'dataset' => $dataset,
            'printedAt' => Formatters::dateTime(Carbon::now()),
        ])->setPaper('a4', $dataset['landscape'] ? 'landscape' : 'portrait');

        return $pdf->download($dataset['filename_base'].'.pdf');
    }

    private function safeFileSlug(string $text): string
    {
        $clean = preg_replace('/[^A-Za-z0-9]+/', '_', trim($text));

        return trim((string) $clean, '_') ?: 'Studora';
    }
}
