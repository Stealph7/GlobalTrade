<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Translation extends Model
{
    use HasFactory;

    protected $fillable = [
        'translatable_type',
        'translatable_id',
        'field',
        'locale',
        'value',
        'source_language',
        'translation_service',
        'is_auto_translated',
        'translated_at',
    ];

    protected $casts = [
        'is_auto_translated' => 'boolean',
        'translated_at' => 'datetime',
    ];

    public function translatable()
    {
        return $this->morphTo();
    }

    public function scopeByLocale($query, $locale)
    {
        return $query->where('locale', $locale);
    }

    public function scopeByField($query, $field)
    {
        return $query->where('field', $field);
    }

    public function scopeAutoTranslated($query)
    {
        return $query->where('is_auto_translated', true);
    }

    public function scopeManualTranslated($query)
    {
        return $query->where('is_auto_translated', false);
    }

    public function scopeByTranslatable($query, $translatableType, $translatableId)
    {
        return $query->where('translatable_type', $translatableType)
                    ->where('translatable_id', $translatableId);
    }

    public function isExpired()
    {
        // Translations expire after 30 days for auto-translated content
        if ($this->is_auto_translated && $this->translated_at) {
            return $this->translated_at->addDays(30)->isPast();
        }

        return false;
    }

    public function markAsTranslated($service = null)
    {
        $this->update([
            'is_auto_translated' => true,
            'translation_service' => $service,
            'translated_at' => now(),
        ]);
    }

    public function markAsManual()
    {
        $this->update([
            'is_auto_translated' => false,
            'translated_at' => now(),
        ]);
    }

    public static function getCachedTranslation($translatableType, $translatableId, $field, $locale)
    {
        return static::where('translatable_type', $translatableType)
                    ->where('translatable_id', $translatableId)
                    ->where('field', $field)
                    ->where('locale', $locale)
                    ->first();
    }

    public static function cacheTranslation($translatableType, $translatableId, $field, $locale, $value, $sourceLanguage = 'en', $service = null)
    {
        return static::updateOrCreate(
            [
                'translatable_type' => $translatableType,
                'translatable_id' => $translatableId,
                'field' => $field,
                'locale' => $locale,
            ],
            [
                'value' => $value,
                'source_language' => $sourceLanguage,
                'translation_service' => $service,
                'is_auto_translated' => !empty($service),
                'translated_at' => now(),
            ]
        );
    }
}
