<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PracticumSubject extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'practicum_period_id',
        'code',
        'name',
        'description',
    ];

    /**
     * @return BelongsTo<PracticumPeriod, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(PracticumPeriod::class, 'practicum_period_id');
    }

    /**
     * @return HasMany<PracticumClass, $this>
     */
    public function classes(): HasMany
    {
        return $this->hasMany(PracticumClass::class)->orderBy('name');
    }
}
