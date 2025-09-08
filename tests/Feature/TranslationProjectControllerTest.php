<?php

namespace Tests\Feature;

use App\Models\Language;
use App\Models\TranslationProject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TranslationProjectControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
    }

    public function test_can_list_projects()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        TranslationProject::factory()->count(3)->create(['user_id' => $user->id]);

        $response = $this->getJson('/api/projects');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => [
                             'id', 'name', 'description', 'status',
                             'source_language', 'target_languages',
                             'deadline', 'progress', 'created_at'
                         ]
                     ]
                 ]);
    }

    public function test_can_create_project()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $sourceLanguage = Language::factory()->create();
        $targetLanguage = Language::factory()->create();

        $projectData = [
            'name' => 'Test Project',
            'description' => 'Test Description',
            'source_language_id' => $sourceLanguage->id,
            'target_language_ids' => [$targetLanguage->id],
            'deadline' => now()->addDays(30)->format('Y-m-d'),
            'status' => 'active',
        ];

        $response = $this->postJson('/api/projects', $projectData);

        $response->assertStatus(201)
                 ->assertJsonFragment([
                     'name' => 'Test Project',
                     'description' => 'Test Description',
                     'status' => 'active',
                 ]);

        $this->assertDatabaseHas('translation_projects', [
            'name' => 'Test Project',
            'user_id' => $user->id,
        ]);
    }

    public function test_cannot_create_project_with_same_source_and_target_language()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $language = Language::factory()->create();

        $projectData = [
            'name' => 'Test Project',
            'description' => 'Test Description',
            'source_language_id' => $language->id,
            'target_language_ids' => [$language->id],
            'deadline' => now()->addDays(30)->format('Y-m-d'),
            'status' => 'active',
        ];

        $response = $this->postJson('/api/projects', $projectData);

        $response->assertStatus(422)
                 ->assertJson([
                     'message' => 'Source language cannot be the same as target language'
                 ]);
    }

    public function test_can_show_project()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $project = TranslationProject::factory()->create(['user_id' => $user->id]);

        $response = $this->getJson("/api/projects/{$project->id}");

        $response->assertStatus(200)
                 ->assertJsonFragment([
                     'id' => $project->id,
                     'name' => $project->name,
                 ]);
    }

    public function test_cannot_show_other_users_project()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $project = TranslationProject::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->getJson("/api/projects/{$project->id}");

        $response->assertStatus(403);
    }

    public function test_admin_can_show_any_project()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();
        Sanctum::actingAs($admin);

        $project = TranslationProject::factory()->create(['user_id' => $user->id]);

        $response = $this->getJson("/api/projects/{$project->id}");

        $response->assertStatus(200)
                 ->assertJsonFragment([
                     'id' => $project->id,
                     'name' => $project->name,
                 ]);
    }

    public function test_can_update_own_project()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $project = TranslationProject::factory()->create(['user_id' => $user->id]);
        $sourceLanguage = Language::factory()->create();
        $targetLanguages = Language::factory()->count(2)->create();
        
        $updateData = [
            'name' => 'Updated Project Name',
            'description' => 'Updated Description',
            'status' => 'completed',
            'source_language_id' => $sourceLanguage->id,
            'target_language_ids' => $targetLanguages->pluck('id')->toArray(),
        ];

        $response = $this->putJson("/api/projects/{$project->id}", $updateData);

        $response->assertStatus(200)
                 ->assertJsonFragment($updateData);

        $expectedData = $updateData;
        $expectedData['target_language_ids'] = json_encode($updateData['target_language_ids']);
        
        $this->assertDatabaseHas('translation_projects', array_merge(
            ['id' => $project->id],
            $expectedData
        ));
    }

    public function test_cannot_update_other_users_project()
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        Sanctum::actingAs($user);

        $project = TranslationProject::factory()->create(['user_id' => $otherUser->id]);
        $updateData = ['name' => 'Updated Project Name'];

        $response = $this->putJson("/api/projects/{$project->id}", $updateData);

        $response->assertStatus(403);
    }

    public function test_can_delete_own_project()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $project = TranslationProject::factory()->create(['user_id' => $user->id]);

        $response = $this->deleteJson("/api/projects/{$project->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('translation_projects', ['id' => $project->id]);
    }

    public function test_can_get_project_statistics()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $project = TranslationProject::factory()->create(['user_id' => $user->id]);

        $response = $this->getJson("/api/projects/{$project->id}/statistics");

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'success',
                     'data' => [
                         'total_keys',
                         'completed_translations',
                         'pending_translations',
                         'draft_translations',
                         'missing_translations',
                         'completion_percentage'
                     ]
                 ]);
    }

    public function test_project_creation_requires_validation()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/projects', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors([
                     'name',
                     'source_language_id',
                     'target_language_ids'
                 ]);
    }

    public function test_can_filter_projects_by_status()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        TranslationProject::factory()->create([
            'user_id' => $user->id,
            'status' => 'active'
        ]);
        TranslationProject::factory()->create([
            'user_id' => $user->id,
            'status' => 'completed'
        ]);

        $response = $this->getJson('/api/projects?status=active');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data');
    }

    public function test_can_search_projects()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        TranslationProject::factory()->create([
            'user_id' => $user->id,
            'name' => 'Searchable Project'
        ]);
        TranslationProject::factory()->create([
            'user_id' => $user->id,
            'name' => 'Other Project'
        ]);

        $response = $this->getJson('/api/projects?search=Searchable');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data')
                 ->assertJsonFragment(['name' => 'Searchable Project']);
    }
}