<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'practicum_class_id',
        'module_id',
        'name',
        'assessment_type',
        'max_score',
        'included_in_final',
        'is_required',
        'sort_order',
        'status',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_score' => 'float',
            'included_in_final' => 'boolean',
            'is_required' => 'boolean',
            'sort_order' => 'integer',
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
     * @return BelongsTo<Module, $this>
     */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /**
     * @return HasMany<AssessmentScore, $this>
     */
    public function scores(): HasMany
    {
        return $this->hasMany(AssessmentScore::class);
    }

    /**
     * @return array<string, string>
     */
    public static function typeOptions(): array
    {
        return [
            'pretest' => 'Pretest',
            'posttest' => 'Posttest',
            'tugas' => 'Tugas',
            'uts' => 'UTS',
            'uas' => 'UAS',
            'modul' => 'Penilaian Modul',
            'custom' => 'Komponen Tambahan',
        ];
    }

    public function typeLabel(): string
    {
        return self::typeOptions()[$this->assessment_type] ?? ucfirst($this->assessment_type);
    }
}
