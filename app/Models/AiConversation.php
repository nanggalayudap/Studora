<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiConversation extends Model
{
    use HasFactory;

    /** @var array<int, string> */
    protected $fillable = [
        'title',
        'assistant_mode',
        'model_name',
    ];

    /**
     * @return array<string, string>
     */
    public static function modeOptions(): array
    {
        return [
            'general' => 'Asisten Umum Studora',
            'academic' => 'Analis Akademik (IPS/IPK & Jadwal)',
            'practicum' => 'Analis Praktikum (Agregat Aman)',
            'productivity' => 'Asisten Produktivitas & Fokus',
            'report' => 'Draft Laporan Evaluasi Praktikum',
        ];
    }

    public function modeLabel(): string
    {
        return self::modeOptions()[$this->assistant_mode] ?? 'Asisten Umum';
    }

    /**
     * @return HasMany<AiMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(AiMessage::class)->orderBy('id');
    }
}
