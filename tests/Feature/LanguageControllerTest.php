<?php

namespace Tests\Feature;

use App\Models\Language;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LanguageControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
    }

    public function test_can_list_languages()
    {
        Language::factory()->count(3)->create();

        $response = $this->getJson('/api/languages');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => ['id', 'name', 'code', 'is_active', 'created_at', 'updated_at']
                     ]
                 ]);
    }

    public function test_can_get_active_languages()
    {
        Language::factory()->create(['is_active' => true]);
        Language::factory()->create(['is_active' => false]);

        $response = $this->getJson('/api/languages/active');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data');
    }

    public function test_admin_can_create_language()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $languageData = [
            'name' => 'Spanish',
            'code' => 'es',
            'native_name' => 'Español',
            'is_active' => true,
        ];

        $response = $this->postJson('/api/languages', $languageData);

        $response->assertStatus(201)
                 ->assertJsonFragment($languageData);

        $this->assertDatabaseHas('languages', $languageData);
    }

    public function test_non_admin_cannot_create_language()
    {
        $user = User::factory()->create(['role' => 'translator']);
        Sanctum::actingAs($user);

        $languageData = [
            'name' => 'Spanish',
            'code' => 'es',
            'is_active' => true,
        ];

        $response = $this->postJson('/api/languages', $languageData);

        $response->assertStatus(403);
    }

    public function test_admin_can_update_language()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $language = Language::factory()->create();
        $updateData = [
            'name' => 'Updated Language',
            'code' => 'upd',
            'native_name' => 'Updated Native Name',
            'is_active' => false,
        ];

        $response = $this->putJson("/api/languages/{$language->id}", $updateData);

        $response->assertStatus(200)
                 ->assertJsonFragment($updateData);

        $this->assertDatabaseHas('languages', array_merge(['id' => $language->id], $updateData));
    }

    public function test_admin_can_delete_language()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $language = Language::factory()->create();

        $response = $this->deleteJson("/api/languages/{$language->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('languages', ['id' => $language->id]);
    }

    public function test_cannot_delete_language_used_in_projects()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $language = Language::factory()->create();
        
        // Create a translation project using this language
        $project = \App\Models\TranslationProject::factory()->create([
            'source_language_id' => $language->id
        ]);

        $response = $this->deleteJson("/api/languages/{$language->id}");

        $response->assertStatus(422)
                 ->assertJson([
                     'message' => 'Cannot delete language that is being used in projects'
                 ]);

        $this->assertDatabaseHas('languages', ['id' => $language->id]);
    }

    public function test_language_creation_requires_validation()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/languages', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['name', 'code']);
    }

    public function test_language_code_must_be_unique()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin);

        Language::factory()->create(['code' => 'en']);

        $response = $this->postJson('/api/languages', [
            'name' => 'English',
            'code' => 'en',
            'is_active' => true,
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['code']);
    }
}