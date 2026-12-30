<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CalendarEvent extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'title',
        'description',
        'event_type',
        'starts_at',
        'ends_at',
        'related_task_id',
        'related_course_id',
        'related_practicum_class_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            'personal' => 'Agenda Pribadi',
            'study_session' => 'Sesi Belajar',
            'practicum_schedule' => 'Jadwal Praktikum',
            'academic_event' => 'Agenda Akademik',
        ];
    }

    public function typeLabel(): string
    {
        return self::typeOptions()[$this->event_type] ?? ucfirst($this->event_type);
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function relatedTask(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'related_task_id');
    }

    /**
     * @return BelongsTo<Course, $this>
     */
    public function relatedCourse(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'related_course_id');
    }

    /**
     * @return BelongsTo<PracticumClass, $this>
     */
    public function relatedPracticumClass(): BelongsTo
    {
        return $this->belongsTo(PracticumClass::class, 'related_practicum_class_id');
    }
}
