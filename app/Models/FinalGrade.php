<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinalGrade extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'enrollment_id',
        'grade_configuration_id',
        'raw_final_score',
        'letter_grade',
        'finalized_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'raw_final_score' => 'float',
            'finalized_at' => 'datetime',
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
     * @return BelongsTo<GradeConfiguration, $this>
     */
    public function configuration(): BelongsTo
    {
        return $this->belongsTo(GradeConfiguration::class, 'grade_configuration_id');
    }
}
