<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TranslationProject extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'user_id',
        'source_language_id',
        'status',
        'deadline',
    ];

    protected $casts = [
        'deadline' => 'datetime',
    ];

    /**
     * Get the project owner
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the source language
     */
    public function sourceLanguage(): BelongsTo
    {
        return $this->belongsTo(Language::class, 'source_language_id');
    }

    /**
     * Get all translation keys for this project
     */
    public function translationKeys(): HasMany
    {
        return $this->hasMany(TranslationKey::class, 'project_id');
    }

    /**
     * Get target languages for this project
     */
    public function targetLanguages(): BelongsToMany
    {
        return $this->belongsToMany(Language::class, 'translation_project_languages', 'project_id', 'language_id');
    }

    /**
     * Get translation progress for the project
     */
    public function getTranslationProgress()
    {
        $totalKeys = $this->translationKeys()->count();
        $targetLanguageCount = $this->targetLanguages()->count();
        $totalTranslationsNeeded = $totalKeys * $targetLanguageCount;
        
        if ($totalTranslationsNeeded === 0) {
            return 100;
        }
        
        $completedTranslations = Translation::whereHas('translationKey', function ($query) {
            $query->where('project_id', $this->id);
        })->where('status', 'approved')->count();
        
        return round(($completedTranslations / $totalTranslationsNeeded) * 100, 2);
    }

    /**
     * Scope to get active projects
     */
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
