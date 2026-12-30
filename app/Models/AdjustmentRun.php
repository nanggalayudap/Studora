<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdjustmentRun extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'practicum_class_id',
        'grade_configuration_id',
        'method',
        'parameter_value',
        'reason',
        'status',
        'applied_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parameter_value' => 'float',
            'applied_at' => 'datetime',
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
     * @return BelongsTo<GradeConfiguration, $this>
     */
    public function configuration(): BelongsTo
    {
        return $this->belongsTo(GradeConfiguration::class, 'grade_configuration_id');
    }

    /**
     * @return HasMany<AdjustmentResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(AdjustmentResult::class);
    }

    public function methodLabel(): string
    {
        return match ($this->method) {
            'fixed' => 'Fixed (+K, maks 100)',
            'proportional' => 'Proportional Capped',
            default => ucfirst($this->method),
        };
    }

    public function statusLabel(): string
    {
        return $this->status === 'applied' ? 'Diterapkan' : 'Simulasi';
    }
}
