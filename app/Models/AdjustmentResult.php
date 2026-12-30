<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdjustmentResult extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'adjustment_run_id',
        'enrollment_id',
        'original_score',
        'adjusted_score',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'original_score' => 'float',
            'adjusted_score' => 'float',
        ];
    }

    /**
     * @return BelongsTo<AdjustmentRun, $this>
     */
    public function adjustmentRun(): BelongsTo
    {
        return $this->belongsTo(AdjustmentRun::class);
    }

    /**
     * @return BelongsTo<Enrollment, $this>
     */
    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
