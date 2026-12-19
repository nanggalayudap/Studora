<?php

namespace App\Http\Controllers;

use App\Http\Requests\Task\StoreTaskRequest;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Task;
use App\Models\TaskSubtask;
use App\Support\Formatters;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $now = Carbon::now(Formatters::timezone());
        $viewMode = $request->input('view') === 'kanban' ? 'kanban' : 'list';

        $filters = [
            'status' => $request->input('status', ''),
            'priority' => $request->input('priority', ''),
            'category' => $request->input('category', ''),
            'course_id' => $request->input('course_id', ''),
            'deadline' => $request->input('deadline', ''),
            'q' => trim((string) $request->input('q', '')),
        ];

        $query = Task::query()
            ->with(['course.semester', 'subtasks'])
            ->when($filters['status'] !== '', fn ($q) => $q->where('status', $filters['status']))
            ->when($filters['priority'] !== '', fn ($q) => $q->where('priority', $filters['priority']))
            ->when($filters['category'] !== '', fn ($q) => $q->where('category', $filters['category']))
            ->when($filters['course_id'] !== '', fn ($q) => $q->where('course_id', (int) $filters['course_id']))
            ->when($filters['q'] !== '', function ($q) use ($filters): void {
                $search = $filters['q'];
                $q->where(function ($sub) use ($search): void {
                    $sub->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($filters['deadline'] !== '', function ($q) use ($filters, $now): void {
                $appNow = $now->copy()->setTimezone(config('app.timezone', 'Asia/Jakarta'));

                if ($filters['deadline'] === 'overdue') {
                    $q->whereNotIn('status', ['done', 'cancelled'])
                        ->whereNotNull('due_at')
                        ->where('due_at', '<', $appNow);
                } elseif ($filters['deadline'] === 'today') {
                    $q->whereNotNull('due_at')
                        ->whereBetween('due_at', [
                            $now->copy()->startOfDay()->setTimezone(config('app.timezone', 'Asia/Jakarta')),
                            $now->copy()->endOfDay()->setTimezone(config('app.timezone', 'Asia/Jakarta')),
                        ]);
                } elseif ($filters['deadline'] === 'upcoming') {
                    $q->whereNotIn('status', ['done', 'cancelled'])
                        ->whereNotNull('due_at')
                        ->whereBetween('due_at', [
                            $appNow,
                            $now->copy()->addDays(7)->endOfDay()->setTimezone(config('app.timezone', 'Asia/Jakarta')),
                        ]);
                }
            })
            ->orderByRaw("CASE status WHEN 'in_progress' THEN 1 WHEN 'todo' THEN 2 WHEN 'done' THEN 3 ELSE 4 END")
            ->orderByRaw('CASE WHEN due_at IS NULL THEN 1 ELSE 0 END')
            ->orderBy('due_at')
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END");

        $tasks = $query->get();

        $courses = Course::query()
            ->with('semester')
            ->orderByDesc('semester_id')
            ->orderBy('name')
            ->get();

        $overdueCount = Task::query()
            ->whereNotIn('status', ['done', 'cancelled'])
            ->whereNotNull('due_at')
            ->where('due_at', '<', Carbon::now())
            ->count();

        return view('tasks.index', [
            'tasks' => $tasks,
            'tasksByStatus' => $tasks->groupBy('status'),
            'courses' => $courses,
            'filters' => $filters,
            'viewMode' => $viewMode,
            'overdueCount' => $overdueCount,
            'priorityOptions' => Task::priorityOptions(),
            'statusOptions' => Task::statusOptions(),
            'categoryOptions' => Task::categoryOptions(),
        ]);
    }

    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $task = Task::query()->create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'category' => $validated['category'] ?? null,
                'course_id' => $validated['course_id'] ?? null,
                'start_at' => $validated['start_at'] ?? null,
                'due_at' => $validated['due_at'] ?? null,
                'priority' => $validated['priority'],
                'status' => $validated['status'],
                'completed_at' => $validated['status'] === 'done' ? Carbon::now() : null,
            ]);

            $lines = preg_split('/\r\n|\r|\n/', (string) ($validated['subtasks_text'] ?? ''));
            $order = 1;

            foreach ($lines as $line) {
                $clean = trim($line);

                if ($clean === '') {
                    continue;
                }

                $task->subtasks()->create([
                    'title' => $clean,
                    'is_completed' => false,
                    'sort_order' => $order++,
                ]);
            }

            ActivityLog::record(
                action: 'task.created',
                description: "Task \"{$task->title}\" ditambahkan.",
                entityType: 'task',
                entityId: $task->id,
            );
        });

        return Redirect::route('tasks.index', ['view' => $request->input('view', 'list')])
            ->with('status', 'Task berhasil ditambahkan.');
    }

    public function update(StoreTaskRequest $request, Task $task): RedirectResponse
    {
        $validated = $request->validated();

        $task->update([
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'category' => $validated['category'] ?? null,
            'course_id' => $validated['course_id'] ?? null,
            'start_at' => $validated['start_at'] ?? null,
            'due_at' => $validated['due_at'] ?? null,
            'priority' => $validated['priority'],
            'status' => $validated['status'],
            'completed_at' => $validated['status'] === 'done' ? ($task->completed_at ?? Carbon::now()) : null,
        ]);

        return Redirect::route('tasks.index', ['view' => $request->input('view', 'list')])
            ->with('status', 'Task berhasil diperbarui.');
    }

    public function updateStatus(Request $request, Task $task): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'string', Rule::in(['todo', 'in_progress', 'done', 'cancelled'])],
        ]);

        $task->update([
            'status' => $validated['status'],
            'completed_at' => $validated['status'] === 'done' ? Carbon::now() : null,
        ]);

        if ($validated['status'] === 'done') {
            ActivityLog::record(
                action: 'task.completed',
                description: "Task \"{$task->title}\" ditandai selesai.",
                entityType: 'task',
                entityId: $task->id,
            );
        }

        return Redirect::back()->with('status', 'Status task diperbarui.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        $title = $task->title;
        $task->delete();

        ActivityLog::record(
            action: 'task.deleted',
            description: "Task \"{$title}\" dihapus.",
            entityType: 'task',
        );

        return Redirect::back()->with('status', "Task \"{$title}\" dihapus.");
    }

    public function storeSubtask(Request $request, Task $task): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
        ]);

        $nextOrder = ((int) $task->subtasks()->max('sort_order')) + 1;

        $task->subtasks()->create([
            'title' => $validated['title'],
            'is_completed' => false,
            'sort_order' => $nextOrder,
        ]);

        return Redirect::back()->with('status', 'Subtask ditambahkan.');
    }

    public function toggleSubtask(TaskSubtask $subtask): RedirectResponse
    {
        $subtask->update([
            'is_completed' => ! $subtask->is_completed,
        ]);

        return Redirect::back();
    }

    public function destroySubtask(TaskSubtask $subtask): RedirectResponse
    {
        $subtask->delete();

        return Redirect::back();
    }
}
