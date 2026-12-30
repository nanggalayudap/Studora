<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Module extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'practicum_class_id',
        'module_number',
        'name',
        'description',
        'scheduled_at',
        'status',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'module_number' => 'integer',
            'scheduled_at' => 'date',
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
     * @return HasMany<Assessment, $this>
     */
    public function assessments(): HasMany
    {
        return $this->hasMany(Assessment::class)->orderBy('sort_order')->orderBy('id');
    }

    public function statusLabel(): string
    {
        return $this->status === 'archived' ? 'Arsip' : 'Aktif';
    }
}
