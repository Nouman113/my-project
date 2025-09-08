<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TranslationKey extends Model
{
    protected $fillable = [
        'project_id',
        'key',
        'source_text',
        'context',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
    ];

    /**
     * Get the project this key belongs to
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(TranslationProject::class, 'project_id');
    }

    /**
     * Get all translations for this key
     */
    public function translations(): HasMany
    {
        return $this->hasMany(Translation::class);
    }

    /**
     * Get translation for a specific language
     */
    public function getTranslationForLanguage($languageId)
    {
        return $this->translations()->where('language_id', $languageId)->first();
    }

    /**
     * Get approved translation for a specific language
     */
    public function getApprovedTranslationForLanguage($languageId)
    {
        return $this->translations()
            ->where('language_id', $languageId)
            ->where('status', 'approved')
            ->first();
    }

    /**
     * Check if translation exists for a language
     */
    public function hasTranslationForLanguage($languageId)
    {
        return $this->translations()->where('language_id', $languageId)->exists();
    }

    /**
     * Get translation completion percentage for this key
     */
    public function getCompletionPercentage()
    {
        $project = $this->project;
        $targetLanguageCount = count($project->target_language_ids ?? []);
        
        if ($targetLanguageCount === 0) {
            return 100;
        }
        
        $approvedTranslations = $this->translations()->where('status', 'approved')->count();
        
        return round(($approvedTranslations / $targetLanguageCount) * 100, 2);
    }
}
