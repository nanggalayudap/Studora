<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentScore extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'enrollment_id',
        'assessment_id',
        'score',
        'feedback',
        'entered_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'float',
            'entered_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Enrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    /**
     * @return BelongsTo<Assessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    /**
     * @return HasMany<GradeChangeLog, $this>
     */
    public function changeLogs(): HasMany
    {
        return $this->hasMany(GradeChangeLog::class)->orderByDesc('changed_at')->orderByDesc('id');
    }
}
