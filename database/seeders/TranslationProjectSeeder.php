<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\TranslationProject;
use App\Models\User;
use App\Models\Language;

class TranslationProjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get or create a test user
        $user = User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ]
        );

        // Get some languages
        $english = Language::where('code', 'en')->first();
        $spanish = Language::where('code', 'es')->first();
        $french = Language::where('code', 'fr')->first();
        $german = Language::where('code', 'de')->first();

        if (!$english || !$spanish || !$french || !$german) {
            $this->command->error('Languages not found. Please run LanguageSeeder first.');
            return;
        }

        // Create sample translation projects
        $projects = [
            [
                'name' => 'E-commerce Website Translation',
                'description' => 'Translating our main e-commerce platform to reach international markets.',
                'source_language_id' => $english->id,
                'target_languages' => [$spanish->id, $french->id],
            ],
            [
                'name' => 'Mobile App Localization',
                'description' => 'Localizing our mobile application for European markets.',
                'source_language_id' => $english->id,
                'target_languages' => [$german->id, $french->id],
            ],
            [
                'name' => 'Documentation Translation',
                'description' => 'Translating technical documentation for our API.',
                'source_language_id' => $english->id,
                'target_languages' => [$spanish->id],
            ],
            [
                'name' => 'Marketing Materials',
                'description' => 'Translating marketing content for global campaigns.',
                'source_language_id' => $english->id,
                'target_languages' => [$spanish->id, $french->id, $german->id],
            ],
        ];

        foreach ($projects as $projectData) {
            $targetLanguages = $projectData['target_languages'];
            unset($projectData['target_languages']);

            $project = TranslationProject::create([
                'user_id' => $user->id,
                'name' => $projectData['name'],
                'description' => $projectData['description'],
                'source_language_id' => $projectData['source_language_id'],
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Attach target languages
            $project->targetLanguages()->attach($targetLanguages);
        }

        $this->command->info('Translation projects seeded successfully!');
    }
}