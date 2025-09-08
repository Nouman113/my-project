<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TranslationKey;
use App\Models\TranslationProject;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class TranslationKeyController extends Controller
{
    /**
     * Display a listing of the resource for a specific project.
     */
    public function index(Request $request, TranslationProject $project): JsonResponse
    {
        // Check if user owns the project
        if ($project->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to project'
            ], 403);
        }

        $query = $project->translationKeys()->with(['translations.language']);

        // Search by key or source text
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('key', 'like', "%{$search}%")
                  ->orWhere('source_text', 'like', "%{$search}%");
            });
        }

        // Filter by completion status
        if ($request->has('completion_status')) {
            $status = $request->get('completion_status');
            if ($status === 'completed') {
                $query->whereHas('translations', function ($q) {
                    $q->where('status', 'approved');
                });
            } elseif ($status === 'incomplete') {
                $query->whereDoesntHave('translations', function ($q) {
                    $q->where('status', 'approved');
                });
            }
        }

        $keys = $query->orderBy('key')->get();

        // Add completion percentage for each key
        $keys->each(function ($key) {
            $key->completion_percentage = $key->getCompletionPercentage();
        });

        return response()->json([
            'success' => true,
            'data' => $keys
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, TranslationProject $project): JsonResponse
    {
        // Check if user owns the project
        if ($project->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to project'
            ], 403);
        }

        $validated = $request->validate([
            'key' => [
                'required',
                'string',
                'max:255',
                Rule::unique('translation_keys')->where(function ($query) use ($project) {
                    return $query->where('project_id', $project->id);
                })
            ],
            'source_text' => 'required|string',
            'context' => 'nullable|string',
            'metadata' => 'nullable|array'
        ]);

        $validated['project_id'] = $project->id;
        $key = TranslationKey::create($validated);
        $key->load(['translations.language']);

        return response()->json([
            'success' => true,
            'message' => 'Translation key created successfully',
            'data' => $key
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(TranslationProject $project, TranslationKey $key): JsonResponse
    {
        // Check if user owns the project and key belongs to project
        if ($project->user_id !== Auth::id() || $key->project_id !== $project->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access'
            ], 403);
        }

        $key->load([
            'project',
            'translations' => function ($query) {
                $query->with(['language', 'translator', 'reviewer']);
            }
        ]);

        $key->completion_percentage = $key->getCompletionPercentage();

        return response()->json([
            'success' => true,
            'data' => $key
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TranslationProject $project, TranslationKey $key): JsonResponse
    {
        // Check if user owns the project and key belongs to project
        if ($project->user_id !== Auth::id() || $key->project_id !== $project->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access'
            ], 403);
        }

        $validated = $request->validate([
            'key' => [
                'required',
                'string',
                'max:255',
                Rule::unique('translation_keys')->where(function ($query) use ($project) {
                    return $query->where('project_id', $project->id);
                })->ignore($key->id)
            ],
            'source_text' => 'required|string',
            'context' => 'nullable|string',
            'metadata' => 'nullable|array'
        ]);

        $key->update($validated);
        $key->load(['translations.language']);

        return response()->json([
            'success' => true,
            'message' => 'Translation key updated successfully',
            'data' => $key
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TranslationProject $project, TranslationKey $key): JsonResponse
    {
        // Check if user owns the project and key belongs to project
        if ($project->user_id !== Auth::id() || $key->project_id !== $project->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access'
            ], 403);
        }

        $key->delete();

        return response()->json([
            'success' => true,
            'message' => 'Translation key deleted successfully'
        ]);
    }

    /**
     * Bulk import translation keys
     */
    public function bulkImport(Request $request, TranslationProject $project): JsonResponse
    {
        // Check if user owns the project
        if ($project->user_id !== Auth::id()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to project'
            ], 403);
        }

        $validated = $request->validate([
            'keys' => 'required|array|min:1',
            'keys.*.key' => 'required|string|max:255',
            'keys.*.source_text' => 'required|string',
            'keys.*.context' => 'nullable|string',
            'keys.*.metadata' => 'nullable|array'
        ]);

        $createdKeys = [];
        $skippedKeys = [];
        $errors = [];

        foreach ($validated['keys'] as $keyData) {
            // Check if key already exists in project
            $existingKey = TranslationKey::where('project_id', $project->id)
                ->where('key', $keyData['key'])
                ->first();

            if ($existingKey) {
                $skippedKeys[] = $keyData['key'];
                continue;
            }

            try {
                $keyData['project_id'] = $project->id;
                $key = TranslationKey::create($keyData);
                $createdKeys[] = $key;
            } catch (\Exception $e) {
                $errors[] = [
                    'key' => $keyData['key'],
                    'error' => $e->getMessage()
                ];
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Bulk import completed',
            'data' => [
                'created_count' => count($createdKeys),
                'skipped_count' => count($skippedKeys),
                'error_count' => count($errors),
                'created_keys' => $createdKeys,
                'skipped_keys' => $skippedKeys,
                'errors' => $errors
            ]
        ]);
    }
}
