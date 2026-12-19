<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicGrade extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'course_id',
        'grade_scale_id',
        'numeric_score',
        'letter_grade',
        'grade_point',
        'status',
        'is_included_in_gpa',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numeric_score' => 'float',
            'grade_point' => 'float',
            'is_included_in_gpa' => 'boolean',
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
     * @return BelongsTo<GradeScale, $this>
     */
    public function gradeScale(): BelongsTo
    {
        return $this->belongsTo(GradeScale::class);
    }

    public function isFinal(): bool
    {
        return $this->status === 'final';
    }
}
