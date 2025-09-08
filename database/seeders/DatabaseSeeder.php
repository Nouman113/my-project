<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Language;
use App\Models\TranslationProject;
use App\Models\TranslationKey;
use App\Models\Translation;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create test user or get existing one
        $user = User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'role' => 'admin',
                'password' => bcrypt('password'),
                'email_verified_at' => now()
            ]
        );

        // Create languages
        $languages = [
            ['code' => 'en', 'name' => 'English', 'native_name' => 'English', 'is_active' => true],
            ['code' => 'es', 'name' => 'Spanish', 'native_name' => 'Español', 'is_active' => true],
            ['code' => 'fr', 'name' => 'French', 'native_name' => 'Français', 'is_active' => true],
            ['code' => 'de', 'name' => 'German', 'native_name' => 'Deutsch', 'is_active' => true],
            ['code' => 'it', 'name' => 'Italian', 'native_name' => 'Italiano', 'is_active' => true],
        ];

        foreach ($languages as $langData) {
            Language::firstOrCreate(
                ['code' => $langData['code']],
                $langData
            );
        }

        $english = Language::where('code', 'en')->first();
        $spanish = Language::where('code', 'es')->first();
        $french = Language::where('code', 'fr')->first();
        $german = Language::where('code', 'de')->first();

        // Create sample translation projects
        $project1 = TranslationProject::firstOrCreate(
            [
                'name' => 'Website Localization',
                'user_id' => $user->id
            ],
            [
                'description' => 'Translate the main website into multiple languages',
                'source_language_id' => $english->id,
                'target_language_ids' => [$spanish->id, $french->id, $german->id],
                'status' => 'active',
                'deadline' => now()->addMonths(2)
            ]
        );

        $project2 = TranslationProject::firstOrCreate(
            [
                'name' => 'Mobile App Translation',
                'user_id' => $user->id
            ],
            [
                'description' => 'Localize mobile application strings',
                'source_language_id' => $english->id,
                'target_language_ids' => [$spanish->id, $french->id],
                'status' => 'active',
                'deadline' => now()->addMonth()
            ]
        );

        // Create translation keys for project 1
        $keys1 = [
            ['key' => 'welcome_message', 'source_text' => 'Welcome to our website!', 'context' => 'Homepage greeting'],
            ['key' => 'login_button', 'source_text' => 'Login', 'context' => 'Authentication button'],
            ['key' => 'signup_button', 'source_text' => 'Sign Up', 'context' => 'Registration button'],
            ['key' => 'about_us', 'source_text' => 'About Us', 'context' => 'Navigation menu item'],
            ['key' => 'contact_us', 'source_text' => 'Contact Us', 'context' => 'Navigation menu item'],
        ];

        foreach ($keys1 as $keyData) {
            $key = TranslationKey::create(array_merge($keyData, ['project_id' => $project1->id]));
            
            // Create some translations
            if ($keyData['key'] === 'welcome_message') {
                Translation::create([
                    'translation_key_id' => $key->id,
                    'language_id' => $spanish->id,
                    'translated_text' => '¡Bienvenido a nuestro sitio web!',
                    'status' => 'approved',
                    'translator_id' => $user->id
                ]);
                Translation::create([
                    'translation_key_id' => $key->id,
                    'language_id' => $french->id,
                    'translated_text' => 'Bienvenue sur notre site web!',
                    'status' => 'pending_review',
                    'translator_id' => $user->id
                ]);
            }
            
            if ($keyData['key'] === 'login_button') {
                Translation::create([
                    'translation_key_id' => $key->id,
                    'language_id' => $spanish->id,
                    'translated_text' => 'Iniciar Sesión',
                    'status' => 'approved',
                    'translator_id' => $user->id
                ]);
            }
        }

        // Create translation keys for project 2
        $keys2 = [
            ['key' => 'app_name', 'source_text' => 'My App', 'context' => 'Application name'],
            ['key' => 'settings', 'source_text' => 'Settings', 'context' => 'Menu item'],
            ['key' => 'profile', 'source_text' => 'Profile', 'context' => 'User profile section'],
        ];

        foreach ($keys2 as $keyData) {
            $key = TranslationKey::create(array_merge($keyData, ['project_id' => $project2->id]));
            
            // Create some translations
            if ($keyData['key'] === 'app_name') {
                Translation::create([
                    'translation_key_id' => $key->id,
                    'language_id' => $spanish->id,
                    'translated_text' => 'Mi Aplicación',
                    'status' => 'draft',
                    'translator_id' => $user->id
                ]);
            }
        }
    }
}
