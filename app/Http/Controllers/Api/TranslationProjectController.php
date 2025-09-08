<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TranslationProject;
use App\Models\Language;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class TranslationProjectController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = TranslationProject::with(['owner', 'sourceLanguage'])
            ->where('user_id', Auth::id());

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->get('status'));
        }

        // Search by name
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where('name', 'like', "%{$search}%");
        }

        // Sort by creation date (newest first)
        $projects = $query->orderBy('created_at', 'desc')->get();

        // Add progress and target languages information
        $projects->each(function ($project) {
            $project->progress = $project->getTranslationProgress();
            $project->target_languages = $project->targetLanguages();
        });

        return response()->json([
            'success' => true,
            'data' => $projects
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'source_language_id' => 'required|exists:languages,id',
            'target_language_ids' => 'required|array|min:1',
            'target_language_ids.*' => 'exists:languages,id',
            'deadline' => 'nullable|date|after:today'
        ]);

        // Ensure source language is not in target languages
        if (in_array($validated['source_language_id'], $validated['target_language_ids'])) {
            return response()->json([
                'success' => false,
                'message' => 'Source language cannot be the same as target language'
            ], 422);
        }

        $validated['user_id'] = Auth::id();
        $validated['status'] = 'active';

        $project = TranslationProject::create($validated);
        $project->load(['owner', 'sourceLanguage']);

        return response()->json([
            'success' => true,
            'message' => 'Project created successfully',
            'data' => $project
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(TranslationProject $translationProject): JsonResponse
    {
        $user = Auth::user();
        // Check if user owns the project or is an admin
        if ($translationProject->user_id !== $user->id && $user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to project'
            ], 403);
        }

        $translationProject->load([
            'owner',
            'sourceLanguage',
            'translationKeys' => function ($query) {
                $query->with(['translations' => function ($q) {
                    $q->with(['language', 'translator', 'reviewer']);
                }]);
            }
        ]);

        // Add progress and target languages
        $translationProject->progress = $translationProject->getTranslationProgress();
        $translationProject->target_languages = $translationProject->targetLanguages();

        return response()->json([
            'success' => true,
            'data' => $translationProject
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TranslationProject $translationProject): JsonResponse
    {
        // Check if user owns the project
        if ($translationProject->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to project'
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'source_language_id' => 'required|exists:languages,id',
            'target_language_ids' => 'required|array|min:1',
            'target_language_ids.*' => 'exists:languages,id',
            'status' => 'in:active,completed,archived',
            'deadline' => 'nullable|date'
        ]);

        // Ensure source language is not in target languages
        if (in_array($validated['source_language_id'], $validated['target_language_ids'])) {
            return response()->json([
                'success' => false,
                'message' => 'Source language cannot be the same as target language'
            ], 422);
        }

        $translationProject->update($validated);
        $translationProject->load(['owner', 'sourceLanguage']);

        return response()->json([
            'success' => true,
            'message' => 'Project updated successfully',
            'data' => $translationProject
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TranslationProject $translationProject): JsonResponse
    {
        // Check if user owns the project
        if ($translationProject->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to project'
            ], 403);
        }

        $translationProject->delete();

        return response()->json([
            'success' => true,
            'message' => 'Project deleted successfully'
        ]);
    }

    /**
     * Get project statistics
     */
    public function statistics(TranslationProject $translationProject): JsonResponse
    {
        // Check if user owns the project
        if ($translationProject->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to project'
            ], 403);
        }

        $totalKeys = $translationProject->translationKeys()->count();
        $targetLanguageCount = count($translationProject->target_language_ids ?? []);
        $totalTranslations = $totalKeys * $targetLanguageCount;
        
        $completedTranslations = $translationProject->translationKeys()
            ->with('translations')
            ->get()
            ->sum(function ($key) {
                return $key->translations()->where('status', 'approved')->count();
            });

        $pendingTranslations = $translationProject->translationKeys()
            ->with('translations')
            ->get()
            ->sum(function ($key) {
                return $key->translations()->where('status', 'pending_review')->count();
            });

        $draftTranslations = $translationProject->translationKeys()
            ->with('translations')
            ->get()
            ->sum(function ($key) {
                return $key->translations()->where('status', 'draft')->count();
            });

        return response()->json([
            'success' => true,
            'data' => [
                'total_keys' => $totalKeys,
                'target_languages' => $targetLanguageCount,
                'total_translations_needed' => $totalTranslations,
                'completed_translations' => $completedTranslations,
                'pending_translations' => $pendingTranslations,
                'draft_translations' => $draftTranslations,
                'missing_translations' => $totalTranslations - $completedTranslations - $pendingTranslations - $draftTranslations,
                'completion_percentage' => $totalTranslations > 0 ? round(($completedTranslations / $totalTranslations) * 100, 2) : 0
            ]
        ]);
    }
}
