<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Translation;
use App\Models\TranslationKey;
use App\Models\TranslationProject;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TranslationController extends Controller
{
    /**
     * Display translations for a specific key
     */
    public function index(Request $request, TranslationProject $project, TranslationKey $key): JsonResponse
    {
        // Check if user owns the project and key belongs to project
        if ($project->user_id !== Auth::id() || $key->project_id !== $project->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access'
            ], 403);
        }

        $query = $key->translations()->with(['language', 'translator', 'reviewer']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }

        // Filter by language
        if ($request->has('language_id')) {
            $query->where('language_id', $request->get('language_id'));
        }

        $translations = $query->orderBy('language_id')->get();

        return response()->json([
            'success' => true,
            'data' => $translations
        ]);
    }

    /**
     * Store a newly created translation
     */
    public function store(Request $request, TranslationProject $project, TranslationKey $key): JsonResponse
    {
        // Check if user owns the project and key belongs to project
        if ($project->user_id !== Auth::id() || $key->project_id !== $project->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access'
            ], 403);
        }

        $validated = $request->validate([
            'language_id' => [
                'required',
                'exists:languages,id',
                Rule::unique('translations')->where(function ($query) use ($key) {
                    return $query->where('translation_key_id', $key->id);
                })
            ],
            'translated_text' => 'required|string',
            'status' => 'in:draft,pending_review'
        ]);

        // Verify language is in project's target languages
        if (!in_array($validated['language_id'], $project->target_language_ids ?? [])) {
            return response()->json([
                'success' => false,
                'message' => 'Language is not a target language for this project'
            ], 422);
        }

        $validated['translation_key_id'] = $key->id;
        $validated['translator_id'] = Auth::id();
        $validated['status'] = $validated['status'] ?? 'draft';

        $translation = Translation::create($validated);
        $translation->load(['language', 'translator', 'reviewer']);

        return response()->json([
            'success' => true,
            'message' => 'Translation created successfully',
            'data' => $translation
        ], 201);
    }

    /**
     * Display the specified translation
     */
    public function show(TranslationProject $project, TranslationKey $key, Translation $translation): JsonResponse
    {
        // Check authorization and relationships
        if ($project->user_id !== Auth::id() || 
            $key->project_id !== $project->id || 
            $translation->translation_key_id !== $key->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access'
            ], 403);
        }

        $translation->load(['language', 'translator', 'reviewer', 'translationKey']);

        return response()->json([
            'success' => true,
            'data' => $translation
        ]);
    }

    /**
     * Update the specified translation
     */
    public function update(Request $request, TranslationProject $project, TranslationKey $key, Translation $translation): JsonResponse
    {
        // Check authorization and relationships
        if ($project->user_id !== Auth::id() || 
            $key->project_id !== $project->id || 
            $translation->translation_key_id !== $key->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access'
            ], 403);
        }

        // Only allow updates if translation is not approved or user is the translator
        if ($translation->status === 'approved' && $translation->translator_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot modify approved translation'
            ], 422);
        }

        $validated = $request->validate([
            'translated_text' => 'required|string',
            'status' => 'in:draft,pending_review'
        ]);

        // Reset review fields if content changes
        if ($translation->translated_text !== $validated['translated_text']) {
            $validated['reviewer_id'] = null;
            $validated['reviewer_notes'] = null;
            $validated['reviewed_at'] = null;
            $validated['status'] = 'draft';
        }

        $translation->update($validated);
        $translation->load(['language', 'translator', 'reviewer']);

        return response()->json([
            'success' => true,
            'message' => 'Translation updated successfully',
            'data' => $translation
        ]);
    }

    /**
     * Remove the specified translation
     */
    public function destroy(TranslationProject $project, TranslationKey $key, Translation $translation): JsonResponse
    {
        // Check authorization and relationships
        if ($project->user_id !== Auth::id() || 
            $key->project_id !== $project->id || 
            $translation->translation_key_id !== $key->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access'
            ], 403);
        }

        $translation->delete();

        return response()->json([
            'success' => true,
            'message' => 'Translation deleted successfully'
        ]);
    }

    /**
     * Approve a translation
     */
    public function approve(Request $request, TranslationProject $project, TranslationKey $key, Translation $translation): JsonResponse
    {
        // Check authorization and relationships
        if ($project->user_id !== Auth::id() || 
            $key->project_id !== $project->id || 
            $translation->translation_key_id !== $key->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access'
            ], 403);
        }

        $validated = $request->validate([
            'reviewer_notes' => 'nullable|string'
        ]);

        $translation->approve(Auth::id(), $validated['reviewer_notes'] ?? null);
        $translation->load(['language', 'translator', 'reviewer']);

        return response()->json([
            'success' => true,
            'message' => 'Translation approved successfully',
            'data' => $translation
        ]);
    }

    /**
     * Reject a translation
     */
    public function reject(Request $request, TranslationProject $project, TranslationKey $key, Translation $translation): JsonResponse
    {
        // Check authorization and relationships
        if ($project->user_id !== Auth::id() || 
            $key->project_id !== $project->id || 
            $translation->translation_key_id !== $key->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access'
            ], 403);
        }

        $validated = $request->validate([
            'reviewer_notes' => 'required|string'
        ]);

        $translation->reject(Auth::id(), $validated['reviewer_notes']);
        $translation->load(['language', 'translator', 'reviewer']);

        return response()->json([
            'success' => true,
            'message' => 'Translation rejected successfully',
            'data' => $translation
        ]);
    }

    /**
     * Get translations by language for a project
     */
    public function byLanguage(Request $request, TranslationProject $project, $languageId): JsonResponse
    {
        // Check if user owns the project
        if ($project->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to project'
            ], 403);
        }

        // Verify language is in project's target languages
        if (!in_array($languageId, $project->target_language_ids ?? [])) {
            return response()->json([
                'success' => false,
                'message' => 'Language is not a target language for this project'
            ], 422);
        }

        $query = Translation::whereHas('translationKey', function ($q) use ($project) {
            $q->where('project_id', $project->id);
        })->where('language_id', $languageId)
          ->with(['translationKey', 'language', 'translator', 'reviewer']);

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }

        $translations = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'success' => true,
            'data' => $translations
        ]);
    }
}
