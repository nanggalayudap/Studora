<?php

namespace Tests\Feature;

use App\Models\AppSetting;
use App\Models\Assessment;
use App\Models\CalendarEvent;
use App\Models\ClassSchedule;
use App\Models\Course;
use App\Models\Module;
use App\Models\PomodoroSession;
use App\Models\PomodoroSetting;
use App\Models\PracticumClass;
use App\Models\PracticumPeriod;
use App\Models\PracticumSubject;
use App\Models\Semester;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class CalendarAndPomodoroTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_calendar_unifies_sources_without_duplicating_schedules_or_tasks(): void
    {
        // Pin date to Monday 2026-10-05 09:00 WIB
        Carbon::setTestNow(Carbon::parse('2026-10-05 09:00:00', 'Asia/Jakarta'));

        $semester = Semester::query()->create([
            'name' => 'Ganjil 2026/2027',
            'academic_year' => '2026/2027',
            'semester_type' => 'ganjil',
            'is_active' => true,
        ]);

        $course = Course::query()->create([
            'semester_id' => $semester->id,
            'code' => 'IF201',
            'name' => 'Algoritma Lanjut',
            'credits' => 3,
        ]);

        ClassSchedule::query()->create([
            'course_id' => $course->id,
            'day_of_week' => 1, // Monday
            'start_time' => '08:00',
            'end_time' => '10:30',
            'room' => 'Ruang 301',
        ]);

        Task::query()->create([
            'title' => 'Submit Laporan Minggu 1',
            'category' => 'kuliah',
            'course_id' => $course->id,
            'due_at' => Carbon::parse('2026-10-05 23:59:00', 'Asia/Jakarta'),
            'priority' => 'high',
            'status' => 'todo',
        ]);

        $period = PracticumPeriod::query()->create(['name' => 'Ganjil', 'academic_year' => '2026/2027', 'status' => 'active']);
        $subject = PracticumSubject::query()->create(['practicum_period_id' => $period->id, 'name' => 'Prak Jarkom']);
        $pClass = PracticumClass::query()->create(['practicum_subject_id' => $subject->id, 'name' => 'JK A', 'room' => 'Lab Jarkom']);
        $mod1 = Module::query()->create([
            'practicum_class_id' => $pClass->id,
            'module_number' => 1,
            'name' => 'Subnetting IPv4',
            'scheduled_at' => '2026-10-05',
            'sort_order' => 1,
        ]);
        Assessment::query()->create([
            'practicum_class_id' => $pClass->id,
            'module_id' => $mod1->id,
            'name' => 'Pretest Subnetting',
            'assessment_type' => 'pretest',
            'max_score' => 100,
            'status' => 'active',
        ]);

        // Create custom study session via HTTP
        $this->actingAs($this->owner)
            ->post(route('calendar.store'), [
                'title' => 'Review Materi Graph',
                'event_type' => 'study_session',
                'starts_at' => '2026-10-05 19:00',
                'ends_at' => '2026-10-05 20:30',
                'related_course_id' => $course->id,
                'redirect_view' => 'agenda',
            ])
            ->assertRedirect();

        // Only 1 row exists in calendar_events (schedules, tasks, practicum modules are NOT duplicated)
        $this->assertDatabaseCount('calendar_events', 1);

        $event = CalendarEvent::query()->firstOrFail();

        // Check month, week, and agenda views show unified items
        foreach (['month', 'week', 'agenda'] as $mode) {
            $this->actingAs($this->owner)
                ->get(route('calendar.index', ['view' => $mode, 'date' => '2026-10-05']))
                ->assertOk()
                ->assertSee('Algoritma Lanjut')
                ->assertSee('Submit Laporan Minggu 1')
                ->assertSee('Subnetting IPv4')
                ->assertSee('Review Materi Graph');
        }

        // Update & delete custom event
        $this->actingAs($this->owner)
            ->put(route('calendar.update', $event), [
                'title' => 'Review Materi Graph & Tree',
                'event_type' => 'study_session',
                'starts_at' => '2026-10-05 19:30',
                'ends_at' => '2026-10-05 21:00',
                'redirect_view' => 'agenda',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('calendar_events', ['id' => $event->id, 'title' => 'Review Materi Graph & Tree']);

        $this->actingAs($this->owner)
            ->delete(route('calendar.destroy', $event))
            ->assertRedirect();

        $this->assertDatabaseCount('calendar_events', 0);

        Carbon::setTestNow();
    }

    public function test_pomodoro_persists_session_lifecycle_and_statistics(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-10-06 10:00:00', 'Asia/Jakarta'));

        $this->actingAs($this->owner)
            ->put(route('pomodoro.settings.update'), [
                'focus_minutes' => 30,
                'short_break_minutes' => 5,
                'long_break_minutes' => 20,
                'sessions_before_long_break' => 4,
            ])
            ->assertRedirect(route('pomodoro.index'));

        $this->assertSame(30, PomodoroSetting::current()->focus_minutes);
        $this->assertSame(30, (int) AppSetting::getValue('pomodoro_focus_minutes'));

        // Start focus session
        $this->actingAs($this->owner)
            ->post(route('pomodoro.start'), [
                'session_type' => 'focus',
                'notes' => 'Latihan SQL Join',
            ])
            ->assertRedirect(route('pomodoro.index'));

        $session = PomodoroSession::query()->firstOrFail();
        $this->assertSame('running', $session->status);
        $this->assertSame(30, $session->planned_minutes);

        // Reloading page must NOT auto-complete running session
        $this->actingAs($this->owner)->get(route('pomodoro.index'))->assertOk()->assertSee('Latihan SQL Join');
        $this->assertSame('running', $session->fresh()->status);

        // Starting another concurrent session is blocked
        $this->actingAs($this->owner)
            ->post(route('pomodoro.start'), ['session_type' => 'short_break'])
            ->assertSessionHasErrors('session');

        // Advance 10 minutes and pause
        Carbon::setTestNow(Carbon::parse('2026-10-06 10:10:00', 'Asia/Jakarta'));
        $this->actingAs($this->owner)->patch(route('pomodoro.pause', $session))->assertRedirect();
        $this->assertSame('paused', $session->fresh()->status);
        $this->assertSame(600, $session->fresh()->duration_seconds);

        // Resume at 10:12, complete at 10:27 (+15 min => total 25 min = 1500s)
        Carbon::setTestNow(Carbon::parse('2026-10-06 10:12:00', 'Asia/Jakarta'));
        $this->actingAs($this->owner)->patch(route('pomodoro.resume', $session))->assertRedirect();

        Carbon::setTestNow(Carbon::parse('2026-10-06 10:27:00', 'Asia/Jakarta'));
        $this->actingAs($this->owner)->patch(route('pomodoro.complete', $session))->assertRedirect();

        $completed = $session->fresh();
        $this->assertSame('completed', $completed->status);
        $this->assertSame(1500, $completed->duration_seconds);
        $this->assertNotNull($completed->ended_at);

        // Stats reflect completed session (1 session, 25 minutes)
        $this->actingAs($this->owner)
            ->get(route('pomodoro.index'))
            ->assertOk()
            ->assertSee('1 sesi')
            ->assertSee('25 menit fokus tercatat');

        Carbon::setTestNow();
    }
}
