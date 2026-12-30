<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GradeConfiguration extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'practicum_class_id',
        'name',
        'version',
        'is_active',
        'total_weight',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'is_active' => 'boolean',
            'total_weight' => 'float',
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
     * @return HasMany<GradeWeight, $this>
     */
    public function weights(): HasMany
    {
        return $this->hasMany(GradeWeight::class);
    }

    /**
     * @return HasMany<FinalGrade, $this>
     */
    public function finalGrades(): HasMany
    {
        return $this->hasMany(FinalGrade::class);
    }
}
