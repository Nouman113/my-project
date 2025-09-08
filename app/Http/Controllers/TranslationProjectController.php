<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\TranslationProject;
use App\Models\Language;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Redirect;

class TranslationProjectController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = TranslationProject::with(['owner', 'sourceLanguage', 'targetLanguages'])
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
        $projects = $query->orderBy('created_at', 'desc')->paginate(10);

        // Add progress information
        $projects->getCollection()->transform(function ($project) {
            $project->completion_percentage = $project->getTranslationProgress();
            return $project;
        });

        $languages = Language::where('is_active', true)
            ->orderBy('name')
            ->get();

        return Inertia::render('translations/index', [
            'projects' => $projects,
            'languages' => $languages,
            'filters' => $request->only(['search', 'status'])
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        $languages = Language::where('is_active', true)
            ->orderBy('name')
            ->get();

        return Inertia::render('translations/create', [
            'languages' => $languages
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'source_language_id' => 'required|exists:languages,id',
            'target_language_ids' => 'required|array|min:1',
            'target_language_ids.*' => 'exists:languages,id',
            'deadline' => 'nullable|date|after:today',
            'status' => 'required|in:active,paused,completed'
        ]);

        $project = TranslationProject::create([
            'name' => $validated['name'],
            'description' => $validated['description'],
            'source_language_id' => $validated['source_language_id'],
            'deadline' => $validated['deadline'],
            'status' => $validated['status'],
            'user_id' => Auth::id()
        ]);

        // Attach target languages
        $project->targetLanguages()->attach($validated['target_language_ids']);

        return Redirect::route('translation-projects.show', $project->id)
            ->with('success', 'Translation project created successfully!');
    }

    /**
     * Display the specified resource.
     */
    public function show(TranslationProject $project): Response
    {
        // Ensure user can only view their own projects
        if ($project->user_id !== Auth::id()) {
            abort(403);
        }

        $project->load([
            'owner',
            'sourceLanguage',
            'targetLanguages',
            'translationKeys.translations.language'
        ]);

        // Calculate progress
        $project->completion_percentage = $project->getTranslationProgress();
        $project->target_languages = $project->targetLanguages;

        // Get recent activity for this project
        $recentActivity = [];

        return Inertia::render('translations/show', [
            'project' => $project,
            'recent_activity' => $recentActivity
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(TranslationProject $project): Response
    {
        // Ensure user can only edit their own projects
        if ($project->user_id !== Auth::id()) {
            abort(403);
        }

        $languages = Language::where('is_active', true)
            ->orderBy('name')
            ->get();

        $project->load(['sourceLanguage', 'targetLanguages']);
        $project->target_language_ids = $project->targetLanguages->pluck('id')->toArray();

        return Inertia::render('translations/edit', [
            'project' => $project,
            'languages' => $languages
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, TranslationProject $project): RedirectResponse
    {
        // Ensure user can only update their own projects
        if ($project->user_id !== Auth::id()) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'source_language_id' => 'required|exists:languages,id',
            'target_language_ids' => 'required|array|min:1',
            'target_language_ids.*' => 'exists:languages,id',
            'deadline' => 'nullable|date',
            'status' => 'required|in:active,paused,completed'
        ]);

        $project->update([
            'name' => $validated['name'],
            'description' => $validated['description'],
            'source_language_id' => $validated['source_language_id'],
            'deadline' => $validated['deadline'],
            'status' => $validated['status']
        ]);

        // Sync target languages
        $project->targetLanguages()->sync($validated['target_language_ids']);

        return Redirect::route('translation-projects.show', $project->id)
            ->with('success', 'Translation project updated successfully!');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(TranslationProject $project): RedirectResponse
    {
        // Ensure user can only delete their own projects
        if ($project->user_id !== Auth::id()) {
            abort(403);
        }

        $project->delete();

        return Redirect::route('translation-projects.index')
            ->with('success', 'Translation project deleted successfully!');
    }
}