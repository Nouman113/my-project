<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Language;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class LanguageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Language::query();

        // Filter by active status if requested
        if ($request->has('active')) {
            $query->where('is_active', $request->boolean('active'));
        }

        // Search by name or code
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('native_name', 'like', "%{$search}%");
            });
        }

        $languages = $query->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $languages
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:10|unique:languages,code',
            'name' => 'required|string|max:255',
            'native_name' => 'required|string|max:255',
            'is_active' => 'boolean',
            'is_rtl' => 'boolean'
        ]);

        $language = Language::create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Language created successfully',
            'data' => $language
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Language $language): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $language
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Language $language): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10', Rule::unique('languages')->ignore($language->id)],
            'name' => 'required|string|max:255',
            'native_name' => 'required|string|max:255',
            'is_active' => 'boolean',
            'is_rtl' => 'boolean'
        ]);

        $language->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Language updated successfully',
            'data' => $language->fresh()
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Language $language): JsonResponse
    {
        // Check if language is being used in any projects
        $projectsCount = $language->sourceProjects()->count() + $language->targetProjects()->count();
        
        if ($projectsCount > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot delete language that is being used in projects'
            ], 422);
        }

        $language->delete();

        return response()->json([
            'success' => true,
            'message' => 'Language deleted successfully'
        ]);
    }

    /**
     * Get active languages only
     */
    public function active(): JsonResponse
    {
        $languages = Language::active()->orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data' => $languages
        ]);
    }
}
