<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Translation extends Model
{
    protected $fillable = [
        'translation_key_id',
        'language_id',
        'translated_text',
        'status',
        'translator_id',
        'reviewer_id',
        'reviewer_notes',
        'reviewed_at',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    /**
     * Get the translation key this translation belongs to
     */
    public function translationKey(): BelongsTo
    {
        return $this->belongsTo(TranslationKey::class);
    }

    /**
     * Get the language this translation is in
     */
    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class);
    }

    /**
     * Get the translator who created this translation
     */
    public function translator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'translator_id');
    }

    /**
     * Get the reviewer who reviewed this translation
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    /**
     * Scope to get approved translations
     */
    public function scopeApproved($query)
    {
        return $query->where('status', 'approved');
    }

    /**
     * Scope to get pending translations
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending_review');
    }

    /**
     * Scope to get draft translations
     */
    public function scopeDraft($query)
    {
        return $query->where('status', 'draft');
    }

    /**
     * Mark translation as approved
     */
    public function approve($reviewerId, $notes = null)
    {
        $this->update([
            'status' => 'approved',
            'reviewer_id' => $reviewerId,
            'reviewer_notes' => $notes,
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Mark translation as rejected
     */
    public function reject($reviewerId, $notes = null)
    {
        $this->update([
            'status' => 'rejected',
            'reviewer_id' => $reviewerId,
            'reviewer_notes' => $notes,
            'reviewed_at' => now(),
        ]);
    }
}
