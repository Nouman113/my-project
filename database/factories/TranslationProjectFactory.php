<?php

namespace Database\Factories;

use App\Models\Language;
use App\Models\TranslationProject;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\TranslationProject>
 */
class TranslationProjectFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = TranslationProject::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph(),
            'user_id' => User::factory(),
            'source_language_id' => Language::factory(),
            'target_language_ids' => [Language::factory()->create()->id],
            'status' => $this->faker->randomElement(['active', 'completed', 'archived']),
            'deadline' => $this->faker->dateTimeBetween('now', '+6 months'),
        ];
    }



    /**
     * Indicate that the project is active.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'active',
        ]);
    }

    /**
     * Indicate that the project is completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'completed',
        ]);
    }

    /**
     * Indicate that the project is paused.
     */
    public function paused(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'paused',
        ]);
    }

    /**
     * Indicate that the project is cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => 'cancelled',
        ]);
    }

    /**
     * Create a project with a specific user.
     */
    public function forUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->id,
        ]);
    }

    /**
     * Create a project with a specific source language.
     */
    public function withSourceLanguage(Language $language): static
    {
        return $this->state(fn (array $attributes) => [
            'source_language_id' => $language->id,
        ]);
    }

    /**
     * Create a project with a deadline in the past.
     */
    public function overdue(): static
    {
        return $this->state(fn (array $attributes) => [
            'deadline' => $this->faker->dateTimeBetween('-3 months', '-1 day'),
        ]);
    }

    /**
     * Create a project with a deadline soon.
     */
    public function dueSoon(): static
    {
        return $this->state(fn (array $attributes) => [
            'deadline' => $this->faker->dateTimeBetween('now', '+7 days'),
        ]);
    }
}