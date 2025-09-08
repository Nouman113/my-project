<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Language;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Redirect;

class LanguageController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = Language::query();

        // Search by name or code
        if ($request->has('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('native_name', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status')) {
            $isActive = $request->get('status') === 'active';
            $query->where('is_active', $isActive);
        }

        // Sort by name
        $languages = $query->orderBy('name')->paginate(15);

        return Inertia::render('languages/index', [
            'languages' => $languages,
            'filters' => $request->only(['search', 'status'])
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('languages/create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:languages',
            'code' => 'required|string|max:10|unique:languages',
            'native_name' => 'required|string|max:255',
            'is_active' => 'boolean'
        ]);

        Language::create($validated);

        return Redirect::route('languages.index')
            ->with('success', 'Language created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Language $language): Response
    {
        return Inertia::render('languages/show', [
            'language' => $language
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Language $language): Response
    {
        return Inertia::render('languages/edit', [
            'language' => $language
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Language $language): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:languages,name,' . $language->id,
            'code' => 'required|string|max:10|unique:languages,code,' . $language->id,
            'native_name' => 'required|string|max:255',
            'is_active' => 'boolean'
        ]);

        $language->update($validated);

        return Redirect::route('languages.index')
            ->with('success', 'Language updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Language $language): RedirectResponse
    {
        // Check if language is being used in any projects
        $isUsed = $language->sourceProjects()->exists() || 
                  $language->targetProjects()->exists();

        if ($isUsed) {
            return Redirect::route('languages.index')
                ->with('error', 'Cannot delete language that is being used in projects.');
        }

        $language->delete();

        return Redirect::route('languages.index')
            ->with('success', 'Language deleted successfully!');
    }

    /**
     * Toggle the active status of a language.
     */
    public function toggleStatus(Language $language): RedirectResponse
    {
        $language->update([
            'is_active' => !$language->is_active
        ]);

        $status = $language->is_active ? 'activated' : 'deactivated';
        
        return Redirect::route('languages.index')
            ->with('success', "Language {$status} successfully!");
    }
}