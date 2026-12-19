<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Task extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'title',
        'description',
        'category',
        'course_id',
        'start_at',
        'due_at',
        'priority',
        'status',
        'completed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'due_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /**
     * @return HasMany<TaskSubtask, $this>
     */
    public function subtasks(): HasMany
    {
        return $this->hasMany(TaskSubtask::class)->orderBy('sort_order')->orderBy('id');
    }

    public function isOverdue(?Carbon $reference = null): bool
    {
        if ($this->due_at === null || in_array($this->status, ['done', 'cancelled'], true)) {
            return false;
        }

        return $this->due_at->lt($reference ?? Carbon::now());
    }

    public function priorityLabel(): string
    {
        return match ($this->priority) {
            'low' => 'Rendah',
            'medium' => 'Sedang',
            'high' => 'Tinggi',
            'urgent' => 'Mendesak',
            default => ucfirst($this->priority),
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'todo' => 'Belum Dimulai',
            'in_progress' => 'Dikerjakan',
            'done' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function priorityOptions(): array
    {
        return [
            'low' => 'Rendah',
            'medium' => 'Sedang',
            'high' => 'Tinggi',
            'urgent' => 'Mendesak',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function statusOptions(): array
    {
        return [
            'todo' => 'Belum Dimulai',
            'in_progress' => 'Dikerjakan',
            'done' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function categoryOptions(): array
    {
        return [
            'Kuliah',
            'Praktikum',
            'Pribadi',
            'Organisasi',
            'Lainnya',
        ];
    }
}
