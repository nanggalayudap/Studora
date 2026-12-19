<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\TaskSubtask;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class TaskManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
    }

    public function test_owner_can_create_task_with_subtasks_and_toggle_completion(): void
    {
        $this->actingAs($this->owner)->post(route('tasks.store'), [
            'title' => 'Buat Laporan Modul 2',
            'category' => 'Praktikum',
            'priority' => 'high',
            'status' => 'todo',
            'due_at' => Carbon::now()->addDays(2)->format('Y-m-d\TH:i'),
            'subtasks_text' => "Cek nilai pretest\nRekap posttest",
        ])->assertRedirect(route('tasks.index', ['view' => 'list']));

        $task = Task::query()->where('title', 'Buat Laporan Modul 2')->firstOrFail();
        $this->assertCount(2, $task->subtasks);

        $subtask = $task->subtasks->first();
        $this->actingAs($this->owner)->patch(route('subtasks.toggle', $subtask))->assertRedirect();
        $this->assertTrue($subtask->fresh()->is_completed);

        $this->actingAs($this->owner)->patch(route('tasks.status', $task), [
            'status' => 'done',
        ])->assertRedirect();

        $this->assertSame('done', $task->fresh()->status);
        $this->assertNotNull($task->fresh()->completed_at);
    }

    public function test_tasks_can_be_filtered_by_overdue_and_viewed_in_kanban(): void
    {
        Task::query()->create([
            'title' => 'Tugas Terlambat',
            'priority' => 'urgent',
            'status' => 'todo',
            'due_at' => Carbon::now()->subDay(),
        ]);

        Task::query()->create([
            'title' => 'Tugas Mendatang',
            'priority' => 'low',
            'status' => 'in_progress',
            'due_at' => Carbon::now()->addDays(3),
        ]);

        $this->actingAs($this->owner)
            ->get(route('tasks.index', ['deadline' => 'overdue']))
            ->assertOk()
            ->assertSee('Tugas Terlambat')
            ->assertDontSee('Tugas Mendatang');

        $this->actingAs($this->owner)
            ->get(route('tasks.index', ['view' => 'kanban']))
            ->assertOk()
            ->assertSee('Tugas Terlambat')
            ->assertSee('Tugas Mendatang');
    }

    public function test_subtask_can_be_added_and_deleted_on_existing_task(): void
    {
        $task = Task::query()->create([
            'title' => 'Belajar UTS',
            'priority' => 'medium',
            'status' => 'todo',
        ]);

        $this->actingAs($this->owner)
            ->post(route('tasks.subtasks.store', $task), ['title' => 'Latihan SQL'])
            ->assertRedirect();

        $subtask = TaskSubtask::query()->where('task_id', $task->id)->firstOrFail();

        $this->actingAs($this->owner)
            ->delete(route('subtasks.destroy', $subtask))
            ->assertRedirect();

        $this->assertDatabaseMissing('task_subtasks', ['id' => $subtask->id]);
    }
}
