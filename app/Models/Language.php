<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Language extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'native_name',
        'is_active',
        'is_rtl',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_rtl' => 'boolean',
    ];

    /**
     * Get all translations for this language
     */
    public function translations(): HasMany
    {
        return $this->hasMany(Translation::class);
    }

    /**
     * Get all projects where this language is the source language
     */
    public function sourceProjects(): HasMany
    {
        return $this->hasMany(TranslationProject::class, 'source_language_id');
    }

    /**
     * Get all projects where this language is a target language
     */
    public function targetProjects(): BelongsToMany
    {
        return $this->belongsToMany(TranslationProject::class, 'translation_project_languages', 'language_id', 'project_id');
    }

    /**
     * Scope to get only active languages
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
