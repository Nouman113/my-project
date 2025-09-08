<?php

namespace App\Http\Controllers;

use App\Models\TranslationProject;
use App\Models\Language;
use App\Models\TranslationKey;
use App\Models\Translation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        
        // Get basic statistics
        $totalProjects = TranslationProject::where('user_id', $user->id)->count();
        $activeProjects = TranslationProject::where('user_id', $user->id)->where('status', 'active')->count();
        $completedProjects = TranslationProject::where('user_id', $user->id)->where('status', 'completed')->count();
        $totalLanguages = Language::where('is_active', true)->count();
        
        // Get translation statistics
        $userProjects = TranslationProject::where('user_id', $user->id)->pluck('id');
        $totalKeys = TranslationKey::whereIn('project_id', $userProjects)->count();
        $totalTranslations = Translation::whereHas('translationKey', function ($query) use ($userProjects) {
            $query->whereIn('project_id', $userProjects);
        })->count();
        
        $pendingReviews = Translation::whereHas('translationKey', function ($query) use ($userProjects) {
            $query->whereIn('project_id', $userProjects);
        })->where('status', 'pending_review')->count();
        
        // Calculate overall completion percentage
        $approvedTranslations = Translation::whereHas('translationKey', function ($query) use ($userProjects) {
            $query->whereIn('project_id', $userProjects);
        })->where('status', 'approved')->count();
        
        $overallCompletion = $totalTranslations > 0 ? round(($approvedTranslations / $totalTranslations) * 100, 2) : 0;
        
        // Get recent projects
        $recentProjects = TranslationProject::where('user_id', $user->id)
            ->with(['sourceLanguage'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($project) {
                $project->target_languages = $project->targetLanguages();
                $project->completion_percentage = $project->getTranslationProgress();
                return $project;
            });
        
        // Get completion by language (mock data for now)
        $completionByLanguage = Language::where('is_active', true)
            ->limit(5)
            ->get()
            ->map(function ($language) use ($userProjects) {
                $totalForLanguage = Translation::whereHas('translationKey', function ($query) use ($userProjects) {
                    $query->whereIn('project_id', $userProjects);
                })->where('language_id', $language->id)->count();
                
                $completedForLanguage = Translation::whereHas('translationKey', function ($query) use ($userProjects) {
                    $query->whereIn('project_id', $userProjects);
                })->where('language_id', $language->id)->where('status', 'approved')->count();
                
                return [
                    'language' => $language->name,
                    'completed' => $completedForLanguage,
                    'total' => $totalForLanguage,
                    'percentage' => $totalForLanguage > 0 ? round(($completedForLanguage / $totalForLanguage) * 100, 2) : 0
                ];
            });
        
        // Get monthly progress (last 6 months)
        $monthlyProgress = collect();
        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $monthStart = $date->copy()->startOfMonth();
            $monthEnd = $date->copy()->endOfMonth();
            
            $translations = Translation::whereHas('translationKey', function ($query) use ($userProjects) {
                $query->whereIn('project_id', $userProjects);
            })->whereBetween('created_at', [$monthStart, $monthEnd])->count();
            
            $approvals = Translation::whereHas('translationKey', function ($query) use ($userProjects) {
                $query->whereIn('project_id', $userProjects);
            })->where('status', 'approved')
            ->whereBetween('updated_at', [$monthStart, $monthEnd])->count();
            
            $monthlyProgress->push([
                'month' => $date->format('M Y'),
                'translations' => $translations,
                'approvals' => $approvals
            ]);
        }
        
        // Mock recent activity for now
        $recentActivity = collect([
            [
                'id' => 1,
                'type' => 'project_created',
                'description' => 'Created new translation project',
                'user' => $user,
                'created_at' => Carbon::now()->subHours(2)->toISOString()
            ],
            [
                'id' => 2,
                'type' => 'translation_completed',
                'description' => 'Completed translation for key "welcome_message"',
                'user' => $user,
                'created_at' => Carbon::now()->subHours(5)->toISOString()
            ]
        ]);
        
        return Inertia::render('dashboard', [
            'stats' => [
                'total_projects' => $totalProjects,
                'active_projects' => $activeProjects,
                'completed_projects' => $completedProjects,
                'total_languages' => $totalLanguages,
                'total_keys' => $totalKeys,
                'total_translations' => $totalTranslations,
                'pending_reviews' => $pendingReviews,
                'overall_completion' => $overallCompletion
            ],
            'recent_projects' => $recentProjects,
            'recent_activity' => $recentActivity,
            'completion_by_language' => $completionByLanguage,
            'monthly_progress' => $monthlyProgress
        ]);
    }
}