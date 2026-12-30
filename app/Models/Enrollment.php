<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enrollment extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'practicum_class_id',
        'practicant_id',
        'status',
        'enrolled_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enrolled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<PracticumClass, $this>
     */
    public function practicumClass(): BelongsTo
    {
        return $this->belongsTo(PracticumClass::class);
    }

    /**
     * @return BelongsTo<Practicant, $this>
     */
    public function practicant(): BelongsTo
    {
        return $this->belongsTo(Practicant::class);
    }

    /**
     * @return HasMany<AssessmentScore, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(AssessmentScore::class);
    }

    /**
     * @return HasMany<FinalGrade, $this>
     */
    public function finalGrades(): HasMany
    {
        return $this->hasMany(FinalGrade::class);
    }

    /**
     * @return HasMany<AdjustmentResult, $this>
     */
    public function adjustmentResults(): HasMany
    {
        return $this->hasMany(AdjustmentResult::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'active' => 'Aktif',
            'dropped' => 'Keluar / Drop',
            'completed' => 'Selesai',
            default => ucfirst($this->status),
        };
    }
}
