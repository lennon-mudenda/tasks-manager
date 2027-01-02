<?php

namespace Database\Factories;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $user = User::factory()->create();

        $project = $this->faker->boolean ? Project::factory()->create() : null;

        return [
            'user_id' => $user->id,
            'project_id' => $project ? $project->id : null,
            'name' => $this->faker->words($this->faker->randomDigit()),
            'priority' => Task::getDefaultPriority($user->id, $project ? $project->id : null),
        ];
    }
}
