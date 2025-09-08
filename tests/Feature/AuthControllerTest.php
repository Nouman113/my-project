<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate');
    }

    public function test_user_can_register()
    {
        $userData = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'translator',
        ];

        $response = $this->postJson('/api/register', $userData);

        $response->assertStatus(201)
                 ->assertJsonStructure([
                     'message',
                     'user' => ['id', 'name', 'email', 'role'],
                     'token'
                 ])
                 ->assertJsonFragment([
                     'name' => 'John Doe',
                     'email' => 'john@example.com',
                     'role' => 'translator',
                 ]);

        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'role' => 'translator',
        ]);
    }

    public function test_user_can_register_without_role_defaults_to_translator()
    {
        $userData = [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->postJson('/api/register', $userData);

        $response->assertStatus(201)
                 ->assertJsonFragment(['role' => 'translator']);

        $this->assertDatabaseHas('users', [
            'email' => 'jane@example.com',
            'role' => 'translator',
        ]);
    }

    public function test_registration_requires_validation()
    {
        $response = $this->postJson('/api/register', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_registration_requires_unique_email()
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $userData = [
            'name' => 'John Doe',
            'email' => 'existing@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        $response = $this->postJson('/api/register', $userData);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['email']);
    }

    public function test_user_can_login_with_valid_credentials()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        $loginData = [
            'email' => 'test@example.com',
            'password' => 'password123',
        ];

        $response = $this->postJson('/api/login', $loginData);

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'message',
                     'user' => ['id', 'name', 'email', 'role'],
                     'token'
                 ])
                 ->assertJsonFragment([
                     'email' => 'test@example.com',
                 ]);
    }

    public function test_user_cannot_login_with_invalid_credentials()
    {
        $user = User::factory()->create([
            'email' => 'test@example.com',
            'password' => Hash::make('password123'),
        ]);

        $loginData = [
            'email' => 'test@example.com',
            'password' => 'wrongpassword',
        ];

        $response = $this->postJson('/api/login', $loginData);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['email']);
    }

    public function test_login_requires_validation()
    {
        $response = $this->postJson('/api/login', []);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_authenticated_user_can_logout()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->postJson('/api/logout');

        $response->assertStatus(200)
                 ->assertJson(['message' => 'Logged out successfully']);
    }

    public function test_can_get_authenticated_user()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/user');

        $response->assertStatus(200)
                 ->assertJsonStructure(['user' => ['id', 'name', 'email', 'role']])
                 ->assertJsonFragment([
                     'id' => $user->id,
                     'email' => $user->email,
                 ]);
    }

    public function test_can_update_profile()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $updateData = [
            'name' => 'Updated Name',
            'email' => 'updated@example.com',
        ];

        $response = $this->putJson('/api/profile', $updateData);

        $response->assertStatus(200)
                 ->assertJsonFragment($updateData);

        $this->assertDatabaseHas('users', array_merge(
            ['id' => $user->id],
            $updateData
        ));
    }

    public function test_can_update_password()
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $updateData = [
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ];

        $response = $this->putJson('/api/profile', $updateData);

        $response->assertStatus(200);

        // Verify password was updated
        $user->refresh();
        $this->assertTrue(Hash::check('newpassword123', $user->password));
    }

    public function test_admin_can_get_users_list()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->count(3)->create();
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/users');

        $response->assertStatus(200)
                 ->assertJsonStructure([
                     'data' => [
                         '*' => ['id', 'name', 'email', 'role', 'created_at']
                     ],
                     'current_page',
                     'last_page',
                     'total'
                 ]);
    }

    public function test_non_admin_cannot_get_users_list()
    {
        $user = User::factory()->create(['role' => 'translator']);
        Sanctum::actingAs($user);

        $response = $this->getJson('/api/users');

        $response->assertStatus(403);
    }

    public function test_admin_can_update_user_role()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create(['role' => 'translator']);
        Sanctum::actingAs($admin);

        $response = $this->putJson("/api/users/{$user->id}/role", [
            'role' => 'reviewer'
        ]);

        $response->assertStatus(200)
                 ->assertJsonFragment(['role' => 'reviewer']);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'reviewer'
        ]);
    }

    public function test_non_admin_cannot_update_user_role()
    {
        $user = User::factory()->create(['role' => 'translator']);
        $otherUser = User::factory()->create(['role' => 'translator']);
        Sanctum::actingAs($user);

        $response = $this->putJson("/api/users/{$otherUser->id}/role", [
            'role' => 'reviewer'
        ]);

        $response->assertStatus(403);
    }

    public function test_can_filter_users_by_role()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['role' => 'translator']);
        User::factory()->create(['role' => 'reviewer']);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/users?role=translator');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data');
    }

    public function test_can_search_users()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        User::factory()->create(['name' => 'John Searchable']);
        User::factory()->create(['name' => 'Jane Other']);
        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/users?search=Searchable');

        $response->assertStatus(200)
                 ->assertJsonCount(1, 'data')
                 ->assertJsonFragment(['name' => 'John Searchable']);
    }
}