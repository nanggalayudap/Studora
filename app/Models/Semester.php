<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'name',
        'academic_year',
        'semester_type',
        'start_date',
        'end_date',
        'is_active',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Course, $this>
     */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function semesterTypeLabel(): string
    {
        return match ($this->semester_type) {
            'ganjil' => 'Ganjil',
            'genap' => 'Genap',
            'pendek' => 'Pendek / Antara',
            default => ucfirst($this->semester_type),
        };
    }

    public function statusLabel(): string
    {
        if ($this->is_active) {
            return 'Aktif';
        }

        return match ($this->status) {
            'archived' => 'Arsip',
            'planned' => 'Direncanakan',
            default => 'Nonaktif',
        };
    }
}
