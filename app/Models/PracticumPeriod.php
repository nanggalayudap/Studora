<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class PracticumPeriod extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'name',
        'academic_year',
        'start_date',
        'end_date',
        'status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    /**
     * @return HasMany<PracticumSubject, $this>
     */
    public function subjects(): HasMany
    {
        return $this->hasMany(PracticumSubject::class)->orderBy('name');
    }

    /**
     * @return HasManyThrough<PracticumClass, PracticumSubject, $this>
     */
    public function classes(): HasManyThrough
    {
        return $this->hasManyThrough(PracticumClass::class, PracticumSubject::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'active' => 'Aktif',
            'archived' => 'Arsip',
            'planned' => 'Direncanakan',
            default => ucfirst($this->status),
        };
    }
}
