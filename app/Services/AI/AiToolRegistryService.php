<?php

namespace App\Services\AI;

use App\Models\ActivityLog;
use App\Models\CalendarEvent;
use App\Models\Course;
use App\Models\PracticumClass;
use App\Models\Semester;
use App\Models\Task;
use App\Services\Academic\AcademicSummaryService;
use App\Services\Academic\GpaCalculatorService;
use App\Services\Practicum\PracticumAnalyticsService;
use App\Services\Productivity\CalendarService;
use App\Services\Productivity\PomodoroService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AiToolRegistryService
{
    public const READ_ONLY_TOOLS = [
        'get_today_schedule',
        'get_upcoming_tasks',
        'get_academic_summary',
        'get_gpa_simulation',
        'get_practicum_class_statistics',
        'get_module_statistics',
        'get_incomplete_assessments',
        'get_class_comparison',
    ];

    public const WRITE_TOOLS = [
        'create_task',
        'create_calendar_event',
        'create_study_session',
    ];

    public function __construct(
        private readonly CalendarService $calendarService,
        private readonly AcademicSummaryService $academicSummary,
        private readonly GpaCalculatorService $gpaCalculator,
        private readonly PracticumAnalyticsService $analyticsService,
        private readonly PomodoroService $pomodoroService,
    ) {}

    public function isReadOnlyTool(string $name): bool
    {
        return in_array($name, self::READ_ONLY_TOOLS, true);
    }

    public function isWriteTool(string $name): bool
    {
        return in_array($name, self::WRITE_TOOLS, true);
    }

    /**
     * OpenRouter-compatible JSON schemas for all allowed tools.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toolDefinitions(): array
    {
        return [
            $this->toolSchema('get_today_schedule', 'Ambil agenda hari ini (jadwal kuliah, deadline tugas, praktikum, acara kalender) dan ringkasan Pomodoro hari ini.', [
                'type' => 'object',
                'properties' => (object) [],
            ]),
            $this->toolSchema('get_upcoming_tasks', 'Ambil daftar tugas aktif yang mendekati deadline atau terlambat dalam rentang hari tertentu.', [
                'type' => 'object',
                'properties' => [
                    'days' => ['type' => 'integer', 'description' => 'Rentang hari ke depan (default 14).'],
                ],
            ]),
            $this->toolSchema('get_academic_summary', 'Ambil ringkasan IPS per semester, IPK kumulatif, total SKS, dan mata kuliah dengan nilai relatif rendah.', [
                'type' => 'object',
                'properties' => (object) [],
            ]),
            $this->toolSchema('get_gpa_simulation', 'Hitung simulasi target IPK oleh backend Laravel berdasarkan rencana SKS dan poin nilai.', [
                'type' => 'object',
                'properties' => [
                    'target_ipk' => ['type' => 'number', 'description' => 'Target IPK kumulatif (mis. 3.65).'],
                    'planned_credits' => ['type' => 'integer', 'description' => 'Total SKS yang direncanakan pada semester berjalan.'],
                    'expected_ips' => ['type' => 'number', 'description' => 'Estimasi IPS untuk SKS rencana (0 - 4.0).'],
                ],
                'required' => ['target_ipk', 'planned_credits'],
            ]),
            $this->toolSchema('get_practicum_class_statistics', 'Ambil statistik agregat kelas praktikum (mean, median, min, max, distribusi nilai) TANPA NIM/nama praktikan.', [
                'type' => 'object',
                'properties' => [
                    'class_id' => ['type' => 'integer', 'description' => 'ID kelas praktikum (opsional jika memilih kelas berdasarkan nama).'],
                    'class_name' => ['type' => 'string', 'description' => 'Nama kelas praktikum jika ID belum diketahui (mis. ALPRO A).'],
                ],
            ]),
            $this->toolSchema('get_module_statistics', 'Ambil rata-rata per modul serta modul tertinggi dan terendah pada satu kelas praktikum (teranonimisasi).', [
                'type' => 'object',
                'properties' => [
                    'class_id' => ['type' => 'integer', 'description' => 'ID kelas praktikum.'],
                    'class_name' => ['type' => 'string', 'description' => 'Nama kelas praktikum.'],
                ],
            ]),
            $this->toolSchema('get_incomplete_assessments', 'Ambil jumlah praktikan dengan nilai belum lengkap serta daftar komponen wajib yang kosong (TANPA NIM/nama praktikan).', [
                'type' => 'object',
                'properties' => [
                    'class_id' => ['type' => 'integer', 'description' => 'ID kelas praktikum.'],
                    'class_name' => ['type' => 'string', 'description' => 'Nama kelas praktikum.'],
                ],
            ]),
            $this->toolSchema('get_class_comparison', 'Bandingkan statistik agregat (jumlah praktikan, mean, median, min, max) antarkelas dalam mata praktikum yang sama.', [
                'type' => 'object',
                'properties' => [
                    'class_id' => ['type' => 'integer', 'description' => 'ID kelas acuan.'],
                    'class_name' => ['type' => 'string', 'description' => 'Nama kelas acuan.'],
                ],
            ]),
            $this->toolSchema('create_task', 'Usulkan pembuatan task/tugas baru. Selalu memerlukan preview dan konfirmasi pengguna sebelum disimpan.', [
                'type' => 'object',
                'properties' => [
                    'title' => ['type' => 'string', 'description' => 'Judul task singkat dan jelas.'],
                    'due_at' => ['type' => 'string', 'description' => 'Deadline format YYYY-MM-DD HH:MM (opsional).'],
                    'priority' => ['type' => 'string', 'enum' => ['low', 'medium', 'high', 'urgent']],
                    'category' => ['type' => 'string', 'enum' => ['kuliah', 'praktikum', 'pribadi', 'organisasi', 'lainnya']],
                    'description' => ['type' => 'string', 'description' => 'Catatan task (opsional).'],
                ],
                'required' => ['title'],
            ]),
            $this->toolSchema('create_calendar_event', 'Usulkan pembuatan agenda kalender baru. Selalu memerlukan preview dan konfirmasi pengguna sebelum disimpan.', [
                'type' => 'object',
                'properties' => [
                    'title' => ['type' => 'string', 'description' => 'Judul agenda.'],
                    'starts_at' => ['type' => 'string', 'description' => 'Waktu mulai format YYYY-MM-DD HH:MM.'],
                    'ends_at' => ['type' => 'string', 'description' => 'Waktu selesai format YYYY-MM-DD HH:MM (opsional).'],
                    'event_type' => ['type' => 'string', 'enum' => ['personal', 'study_session', 'practicum_schedule', 'academic_event']],
                    'description' => ['type' => 'string', 'description' => 'Deskripsi agenda (opsional).'],
                ],
                'required' => ['title', 'starts_at'],
            ]),
            $this->toolSchema('create_study_session', 'Usulkan jadwal sesi belajar terfokus di kalender. Selalu memerlukan preview dan konfirmasi pengguna.', [
                'type' => 'object',
                'properties' => [
                    'title' => ['type' => 'string', 'description' => 'Judul sesi belajar.'],
                    'starts_at' => ['type' => 'string', 'description' => 'Waktu mulai format YYYY-MM-DD HH:MM.'],
                    'ends_at' => ['type' => 'string', 'description' => 'Waktu selesai format YYYY-MM-DD HH:MM (opsional).'],
                    'description' => ['type' => 'string', 'description' => 'Materi atau target belajar (opsional).'],
                ],
                'required' => ['title', 'starts_at'],
            ]),
        ];
    }

    /**
     * Execute strictly read-only tools and return anonymized/minimized payloads.
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function executeReadOnlyTool(string $name, array $arguments = []): array
    {
        return match ($name) {
            'get_today_schedule' => $this->getTodaySchedule(),
            'get_upcoming_tasks' => $this->getUpcomingTasks((int) ($arguments['days'] ?? 14)),
            'get_academic_summary' => $this->getAcademicSummary(),
            'get_gpa_simulation' => $this->getGpaSimulation($arguments),
            'get_practicum_class_statistics' => $this->getPracticumClassStatistics($arguments),
            'get_module_statistics' => $this->getModuleStatistics($arguments),
            'get_incomplete_assessments' => $this->getIncompleteAssessments($arguments),
            'get_class_comparison' => $this->getClassComparison($arguments),
            default => ['error' => 'Tool tidak diizinkan atau tidak tersedia.'],
        };
    }

    /**
     * Prepare validated proposal metadata for a write tool without mutating the database.
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public function buildWriteActionProposal(string $name, array $arguments): array
    {
        if (! $this->isWriteTool($name)) {
            throw new OpenRouterException('Aksi tulis yang diminta AI tidak diizinkan.');
        }

        $normalized = $this->normalizeWriteArguments($name, $arguments);

        return [
            'id' => 'act_'.uniqid(),
            'tool' => $name,
            'label' => match ($name) {
                'create_task' => 'Buat Task Baru',
                'create_calendar_event' => 'Tambah Agenda Kalender',
                'create_study_session' => 'Jadwalkan Sesi Belajar',
            },
            'arguments' => $normalized,
            'status' => 'pending',
        ];
    }

    /**
     * Execute a user-confirmed write proposal via validated Laravel persistence.
     *
     * @param  array<string, mixed>  $proposal
     * @return array{summary: string, entity_type: string, entity_id: int}
     */
    public function executeConfirmedAction(array $proposal): array
    {
        $tool = (string) ($proposal['tool'] ?? '');
        $args = is_array($proposal['arguments'] ?? null) ? $proposal['arguments'] : [];
        $normalized = $this->normalizeWriteArguments($tool, $args);

        if ($tool === 'create_task') {
            $task = Task::query()->create([
                'title' => $normalized['title'],
                'description' => $normalized['description'],
                'category' => $normalized['category'],
                'priority' => $normalized['priority'],
                'due_at' => $normalized['due_at'] ? Carbon::parse($normalized['due_at']) : null,
                'status' => 'todo',
            ]);

            ActivityLog::record(
                action: 'ai.action_executed',
                description: "Studora AI (konfirmasi pemilik) membuat task \"{$task->title}\".",
                entityType: 'task',
                entityId: $task->id,
            );

            return [
                'summary' => "Task \"{$task->title}\" berhasil dibuat.",
                'entity_type' => 'task',
                'entity_id' => $task->id,
            ];
        }

        if ($tool === 'create_calendar_event' || $tool === 'create_study_session') {
            $event = $this->calendarService->createEvent([
                'title' => $normalized['title'],
                'description' => $normalized['description'],
                'event_type' => $tool === 'create_study_session' ? 'study_session' : $normalized['event_type'],
                'starts_at' => Carbon::parse($normalized['starts_at']),
                'ends_at' => ! empty($normalized['ends_at']) ? Carbon::parse($normalized['ends_at']) : null,
            ]);

            ActivityLog::record(
                action: 'ai.action_executed',
                description: "Studora AI (konfirmasi pemilik) menambahkan agenda \"{$event->title}\".",
                entityType: 'calendar_event',
                entityId: $event->id,
            );

            return [
                'summary' => "Agenda \"{$event->title}\" ({$event->starts_at->translatedFormat('d M Y H:i')}) berhasil dijadwalkan.",
                'entity_type' => 'calendar_event',
                'entity_id' => $event->id,
            ];
        }

        throw new OpenRouterException('Tindakan tidak dikenal.');
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function normalizeWriteArguments(string $tool, array $arguments): array
    {
        if ($tool === 'create_task') {
            $validator = Validator::make($arguments, [
                'title' => ['required', 'string', 'max:160'],
                'due_at' => ['nullable', 'date'],
                'priority' => ['nullable', 'string', Rule::in(['low', 'medium', 'high', 'urgent'])],
                'category' => ['nullable', 'string', Rule::in(['kuliah', 'praktikum', 'pribadi', 'organisasi', 'lainnya'])],
                'description' => ['nullable', 'string', 'max:1000'],
            ]);

            $validated = $validator->validate();

            return [
                'title' => trim($validated['title']),
                'due_at' => ! empty($validated['due_at']) ? Carbon::parse($validated['due_at'])->format('Y-m-d H:i') : null,
                'priority' => $validated['priority'] ?? 'medium',
                'category' => $validated['category'] ?? 'kuliah',
                'description' => isset($validated['description']) ? trim($validated['description']) : null,
            ];
        }

        $validator = Validator::make($arguments, [
            'title' => ['required', 'string', 'max:160'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'event_type' => ['nullable', 'string', Rule::in(array_keys(CalendarEvent::typeOptions()))],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $validated = $validator->validate();

        return [
            'title' => trim($validated['title']),
            'starts_at' => Carbon::parse($validated['starts_at'])->format('Y-m-d H:i'),
            'ends_at' => ! empty($validated['ends_at']) ? Carbon::parse($validated['ends_at'])->format('Y-m-d H:i') : null,
            'event_type' => $tool === 'create_study_session' ? 'study_session' : ($validated['event_type'] ?? 'personal'),
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getTodaySchedule(): array
    {
        $today = Carbon::now();
        $items = $this->calendarService->eventsInRange($today, $today)
            ->map(fn (array $item): array => [
                'title' => $item['title'],
                'category' => $item['category_label'],
                'time' => $item['time_label'],
                'location' => $item['location'],
                'completed' => $item['is_completed'],
            ])
            ->take(20)
            ->values()
            ->all();

        $pomodoroStats = $this->pomodoroService->statistics();

        return [
            'date' => $today->toDateString(),
            'schedule_count' => count($items),
            'items' => $items,
            'pomodoro_today' => [
                'completed_focus_sessions' => $pomodoroStats['today_focus_sessions'],
                'total_focus_minutes' => $pomodoroStats['today_focus_minutes'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getUpcomingTasks(int $days): array
    {
        $safeDays = max(1, min(60, $days));
        $now = Carbon::now();

        $tasks = Task::query()
            ->whereIn('status', ['todo', 'in_progress'])
            ->with('course')
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_at')
            ->limit(20)
            ->get()
            ->filter(fn (Task $t): bool => $t->due_at === null || $t->due_at->lte($now->copy()->addDays($safeDays)))
            ->map(fn (Task $t): array => [
                'title' => $t->title,
                'category' => $t->category,
                'priority' => $t->priority,
                'status' => $t->status,
                'course' => $t->course?->name,
                'due_at' => $t->due_at?->format('Y-m-d H:i'),
                'is_overdue' => $t->isOverdue($now),
            ])
            ->values()
            ->all();

        return [
            'horizon_days' => $safeDays,
            'open_tasks_count' => count($tasks),
            'tasks' => $tasks,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getAcademicSummary(): array
    {
        $summary = $this->academicSummary->dashboardSummary();
        $semesters = Semester::query()
            ->orderBy('academic_year')
            ->orderBy('id')
            ->get()
            ->map(function (Semester $semester): array {
                $ips = $this->gpaCalculator->calculateSemesterIps($semester);

                return [
                    'semester' => $semester->name,
                    'academic_year' => $semester->academic_year,
                    'is_active' => (bool) $semester->is_active,
                    'ips' => $ips['ips'] !== null ? round($ips['ips'], 2) : null,
                    'counted_credits' => $ips['counted_credits'],
                ];
            })
            ->values()
            ->all();

        $lowCourses = Course::query()
            ->with(['semester', 'grade'])
            ->get()
            ->filter(fn (Course $c): bool => $c->grade !== null && $c->grade->status === 'final' && $c->grade->grade_point !== null && (float) $c->grade->grade_point < 3.0)
            ->sortBy(fn (Course $c): float => (float) $c->grade->grade_point)
            ->take(8)
            ->map(fn (Course $c): array => [
                'course' => $c->name,
                'credits' => $c->credits,
                'letter_grade' => $c->grade->letter_grade,
                'grade_point' => (float) $c->grade->grade_point,
                'semester' => $c->semester?->name,
            ])
            ->values()
            ->all();

        return [
            'cumulative_ipk' => $summary['cumulative_ipk'] !== null ? round($summary['cumulative_ipk'], 2) : null,
            'counted_credits' => $summary['counted_credits'],
            'active_semester' => $summary['active_semester']?->name,
            'active_semester_ips' => $summary['active_semester_ips'] !== null ? round($summary['active_semester_ips'], 2) : null,
            'semesters' => $semesters,
            'lower_performing_courses' => $lowCourses,
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function getGpaSimulation(array $arguments): array
    {
        $targetIpk = max(0.0, min(4.0, (float) ($arguments['target_ipk'] ?? 3.5)));
        $plannedCredits = max(1, min(30, (int) ($arguments['planned_credits'] ?? 20)));
        $expectedIps = max(0.0, min(4.0, (float) ($arguments['expected_ips'] ?? 3.5)));

        $result = $this->gpaCalculator->simulateTargetGpa(
            targetGpa: $targetIpk,
            plannedCourses: [['credits' => $plannedCredits, 'grade_point' => $expectedIps]],
            maxGradePoint: 4.0,
        );

        return [
            'target_ipk' => round($targetIpk, 2),
            'planned_credits' => $plannedCredits,
            'expected_ips' => round($expectedIps, 2),
            'current_ipk' => $result['current_ipk'] !== null ? round($result['current_ipk'], 2) : null,
            'current_credits' => $result['current_credits'],
            'projected_ipk' => $result['projected_ipk'] !== null ? round($result['projected_ipk'], 2) : null,
            'required_average_ips' => $result['required_average_ips'] !== null ? round($result['required_average_ips'], 2) : null,
            'feasibility' => $result['feasibility'],
        ];
    }

    /**
     * Strictly anonymized aggregate statistics (no NIM, no names, no individual student grades).
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function getPracticumClassStatistics(array $arguments): array
    {
        $class = $this->resolvePracticumClass($arguments);

        if (! $class) {
            return ['available_classes' => $this->availableClassLabels(), 'error' => 'Kelas praktikum tidak ditemukan.'];
        }

        $analytics = $this->analyticsService->classAnalytics($class);

        return [
            'class_name' => $class->name,
            'subject' => $class->subject->name,
            'total_active_practicants' => $class->enrollments()->where('status', 'active')->count(),
            'complete_scores_count' => $analytics['class_stats']['count'],
            'incomplete_count' => $analytics['incomplete_practicants']->count(),
            'stats' => $analytics['class_stats'],
            'distribution' => $analytics['distribution'],
            'assessments_summary' => $analytics['assessment_stats']->map(fn (array $row): array => [
                'name' => $row['assessment']->name,
                'type' => $row['assessment']->typeLabel(),
                'filled_count' => $row['filled_count'],
                'expected_count' => $row['expected_count'],
                'mean' => $row['mean'],
                'min' => $row['min'],
                'max' => $row['max'],
            ])->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function getModuleStatistics(array $arguments): array
    {
        $class = $this->resolvePracticumClass($arguments);

        if (! $class) {
            return ['available_classes' => $this->availableClassLabels(), 'error' => 'Kelas praktikum tidak ditemukan.'];
        }

        $analytics = $this->analyticsService->classAnalytics($class);

        return [
            'class_name' => $class->name,
            'subject' => $class->subject->name,
            'highest_module' => $analytics['highest_module']
                ? ['module' => $analytics['highest_module']['module']->name, 'mean' => $analytics['highest_module']['mean']]
                : null,
            'lowest_module' => $analytics['lowest_module']
                ? ['module' => $analytics['lowest_module']['module']->name, 'mean' => $analytics['lowest_module']['mean']]
                : null,
            'modules' => $analytics['module_stats']->map(fn (array $m): array => [
                'module_number' => $m['module']->module_number,
                'module_name' => $m['module']->name,
                'assessments_count' => $m['assessments_count'],
                'mean' => $m['mean'],
            ])->values()->all(),
        ];
    }

    /**
     * Strictly anonymized incomplete assessment summary (NO NIM or practicant name exposed).
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function getIncompleteAssessments(array $arguments): array
    {
        $class = $this->resolvePracticumClass($arguments);

        if (! $class) {
            return ['available_classes' => $this->availableClassLabels(), 'error' => 'Kelas praktikum tidak ditemukan.'];
        }

        $analytics = $this->analyticsService->classAnalytics($class);
        $missingComponentCounts = [];

        foreach ($analytics['incomplete_practicants'] as $row) {
            foreach ($row['missing_components'] as $component) {
                $missingComponentCounts[$component] = ($missingComponentCounts[$component] ?? 0) + 1;
            }
        }

        return [
            'class_name' => $class->name,
            'incomplete_practicants_count' => $analytics['incomplete_practicants']->count(),
            'missing_components_breakdown' => $missingComponentCounts,
            'privacy_note' => 'Identitas praktikan (NIM/nama) dianonimkan dan tidak dikirim ke model AI.',
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function getClassComparison(array $arguments): array
    {
        $class = $this->resolvePracticumClass($arguments);

        if (! $class) {
            return ['available_classes' => $this->availableClassLabels(), 'error' => 'Kelas praktikum tidak ditemukan.'];
        }

        $analytics = $this->analyticsService->classAnalytics($class);

        return [
            'subject' => $class->subject->name,
            'classes' => $analytics['class_comparison']->map(fn (array $row): array => [
                'class_name' => $row['class']->name,
                'practicants_count' => $row['practicants_count'],
                'mean' => $row['mean'],
                'median' => $row['median'],
                'min' => $row['min'],
                'max' => $row['max'],
            ])->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function resolvePracticumClass(array $arguments): ?PracticumClass
    {
        if (! empty($arguments['class_id'])) {
            return PracticumClass::query()->with('subject')->find((int) $arguments['class_id']);
        }

        if (! empty($arguments['class_name'])) {
            $needle = strtolower(trim((string) $arguments['class_name']));
            $all = PracticumClass::query()->with('subject')->get();

            return $all->first(fn (PracticumClass $c): bool => str_contains(strtolower($c->name), $needle));
        }

        return PracticumClass::query()->with('subject')->orderByDesc('id')->first();
    }

    /**
     * @return array<int, array{id: int, name: string, subject: string}>
     */
    private function availableClassLabels(): array
    {
        return PracticumClass::query()
            ->with('subject')
            ->orderBy('name')
            ->get()
            ->map(fn (PracticumClass $c): array => [
                'id' => $c->id,
                'name' => $c->name,
                'subject' => $c->subject->name,
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $parameters
     * @return array<string, mixed>
     */
    private function toolSchema(string $name, string $description, array $parameters): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => $name,
                'description' => $description,
                'parameters' => $parameters,
            ],
        ];
    }
}
