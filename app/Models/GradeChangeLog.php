<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeChangeLog extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'assessment_score_id',
        'old_score',
        'new_score',
        'reason',
        'changed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_score' => 'float',
            'new_score' => 'float',
            'changed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AssessmentScore, $this>
     */
    public function assessmentScore(): BelongsTo
    {
        return $this->belongsTo(AssessmentScore::class);
    }
}
