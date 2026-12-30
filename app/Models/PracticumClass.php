<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PracticumClass extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'practicum_subject_id',
        'name',
        'schedule_text',
        'room',
        'notes',
    ];

    /**
     * @return BelongsTo<PracticumSubject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(PracticumSubject::class, 'practicum_subject_id');
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * @return HasMany<Module, $this>
     */
    public function modules(): HasMany
    {
        return $this->hasMany(Module::class)->orderBy('sort_order')->orderBy('module_number');
    }

    /**
     * @return HasMany<Assessment, $this>
     */
    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<GradeConfiguration, $this>
     */
    public function gradeConfigurations(): HasMany
    {
        return $this->hasMany(GradeConfiguration::class)->orderByDesc('version');
    }

    /**
     * @return HasMany<AdjustmentRun, $this>
     */
    public function adjustmentRuns(): HasMany
    {
        return $this->hasMany(AdjustmentRun::class)->orderByDesc('id');
    }
}
