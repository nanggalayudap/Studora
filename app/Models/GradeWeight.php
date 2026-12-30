<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeWeight extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'grade_configuration_id',
        'assessment_id',
        'weight',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weight' => 'float',
        ];
    }

    /**
     * @return BelongsTo<GradeConfiguration, $this>
     */
    public function configuration(): BelongsTo
    {
        return $this->belongsTo(GradeConfiguration::class, 'grade_configuration_id');
    }

    /**
     * @return BelongsTo<Assessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }
}
