<?php

use App\Models\Task;
use App\Models\User;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutMiddleware(PreventRequestForgery::class);

    $this->user = User::factory()->create();

    $this->actingAs($this->user);
});

function createProject(
    User $user,
    string $name = 'Test Project'
): Project {
    return Project::create([
        'name' => $name,
        'user_id' => $user->id,
    ]);
}

function createTask(
    User $user,
    int $priority = 1,
    ?Project $project = null,
    ?string $name = null
): Task {
    return Task::create([
        'name' => $name ?? "Test Task {$priority}",
        'user_id' => $user->id,
        'project_id' => $project?->id,
        'priority' => $priority,
    ]);
}

it('can create a task', function () {
    $response = $this->postJson(route('tasks.store'), [
        'name' => 'Implement authentication',
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('name', 'Implement authentication')
        ->assertJsonPath('priority', 1);

    $this->assertDatabaseHas('tasks', [
        'name' => 'Implement authentication',
        'user_id' => $this->user->id,
        'priority' => 1,
        'project_id' => null,
    ]);
});

it('can create a task associated with a project', function () {
    $project = createProject($this->user);

    $this->postJson(route('tasks.store'), [
        'name' => 'Build API',
        'project_id' => $project->id,
    ])->assertCreated();

    $this->assertDatabaseHas('tasks', [
        'name' => 'Build API',
        'user_id' => $this->user->id,
        'project_id' => $project->id,
        'priority' => 1,
    ]);
});

it('can update a task', function () {
    $task = createTask($this->user);

    $this->patchJson(route('tasks.update', $task), [
        'name' => 'Updated Task',
    ])
        ->assertOk()
        ->assertJsonPath('name', 'Updated Task');

    expect($task->refresh()->name)->toBe('Updated Task');
});

it('can delete a task', function () {
    $task = createTask($this->user);

    $this->deleteJson(route('tasks.destroy', $task))
        ->assertNoContent();

    $this->assertModelMissing($task);
});

it('automatically assigns the next priority to a new task', function () {
    createTask($this->user, 1);
    createTask($this->user, 2);

    $this->postJson(route('tasks.store'), [
        'name' => 'Third Task',
    ])
        ->assertCreated()
        ->assertJsonPath('priority', 3);
});

it('maintains independent priorities for each project', function () {
    $projectA = createProject($this->user, 'Project A');
    $projectB = createProject($this->user, 'Project B');

    createTask($this->user, 1, $projectA);
    createTask($this->user, 2, $projectA);

    $this->postJson(route('tasks.store'), [
        'name' => 'Project B Task',
        'project_id' => $projectB->id,
    ])
        ->assertCreated()
        ->assertJsonPath('priority', 1);
});

it('rebalances priorities after deleting a task', function () {
    $first = createTask($this->user, 1);
    $second = createTask($this->user, 2);
    $third = createTask($this->user, 3);
    $fourth = createTask($this->user, 4);

    $this->deleteJson(route('tasks.destroy', $second))
        ->assertNoContent();

    expect($first->refresh()->priority)->toBe(1)
        ->and($third->refresh()->priority)->toBe(2)
        ->and($fourth->refresh()->priority)->toBe(3);

    $this->assertModelMissing($second);
});

it('does not allow users to manually assign priorities', function () {
    createTask($this->user, 1);

    $this->postJson(route('tasks.store'), [
        'name' => 'New Task',
        'priority' => 999,
    ])
        ->assertCreated()
        ->assertJsonPath('priority', 2);
});

it('can move a task to a higher priority', function () {
    $first = createTask($this->user, 1);
    $second = createTask($this->user, 2);
    $third = createTask($this->user, 3);
    $fourth = createTask($this->user, 4);

    $this->patchJson(route('tasks.reorder', $fourth), [
        'target_id' => $second->id,
    ])->assertNoContent();

    expect($first->refresh()->priority)->toBe(1)
        ->and($fourth->refresh()->priority)->toBe(2)
        ->and($second->refresh()->priority)->toBe(3)
        ->and($third->refresh()->priority)->toBe(4);
});

it('can move a task to a lower priority', function () {
    $first = createTask($this->user, 1);
    $second = createTask($this->user, 2);
    $third = createTask($this->user, 3);
    $fourth = createTask($this->user, 4);

    $this->patchJson(route('tasks.reorder', $first), [
        'target_id' => $fourth->id,
    ])->assertNoContent();

    expect($second->refresh()->priority)->toBe(1)
        ->and($third->refresh()->priority)->toBe(2)
        ->and($fourth->refresh()->priority)->toBe(3)
        ->and($first->refresh()->priority)->toBe(4);
});

it('does not change priorities when a task is moved to itself', function () {
    $first = createTask($this->user, 1);
    $second = createTask($this->user, 2);

    $this->patchJson(route('tasks.reorder', $first), [
        'target_id' => $first->id,
    ])->assertNoContent();

    expect($first->refresh()->priority)->toBe(1)
        ->and($second->refresh()->priority)->toBe(2);
});

it('cannot reorder tasks across different projects', function () {
    $projectA = createProject($this->user, 'Project A');
    $projectB = createProject($this->user, 'Project B');

    $task = createTask($this->user, 1, $projectA);
    $target = createTask($this->user, 1, $projectB);

    $this->patchJson(route('tasks.reorder', $task), [
        'target_id' => $target->id,
    ])->assertNotFound();

    expect($task->refresh()->priority)->toBe(1)
        ->and($target->refresh()->priority)->toBe(1);
});

it('only updates priorities within the selected project', function () {
    $projectA = createProject($this->user, 'Project A');
    $projectB = createProject($this->user, 'Project B');

    $first = createTask($this->user, 1, $projectA);
    $second = createTask($this->user, 2, $projectA);

    $unaffected = createTask($this->user, 1, $projectB);

    $this->patchJson(route('tasks.reorder', $second), [
        'target_id' => $first->id,
    ])->assertNoContent();

    expect($second->refresh()->priority)->toBe(1)
        ->and($first->refresh()->priority)->toBe(2)
        ->and($unaffected->refresh()->priority)->toBe(1);
});

it('returns tasks ordered by priority', function () {
    createTask($this->user, 3);
    createTask($this->user, 1);
    createTask($this->user, 2);

    $response = $this->getJson(route('tasks.index'))
        ->assertOk()
        ->assertJsonCount(3, 'data');

    expect(collect($response->json('data'))->pluck('priority')->all())
        ->toBe([1, 2, 3]);
});

it('paginates tasks for infinite scrolling', function () {
    foreach (range(1, 25) as $priority) {
        createTask($this->user, $priority);
    }

    $response = $this->getJson(route('tasks.index'));

    $response
        ->assertOk()
        ->assertJsonCount(20, 'data')
        ->assertJsonPath('current_page', 1);

    expect($response->json('next_page_url'))->not->toBeNull();
});

it('returns the remaining tasks on the next page', function () {
    foreach (range(1, 25) as $priority) {
        createTask($this->user, $priority);
    }

    $this->getJson(route('tasks.index', ['page' => 2]))
        ->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonPath('current_page', 2)
        ->assertJsonPath('data.0.priority', 21)
        ->assertJsonPath('next_page_url', null);
});

it('preserves priorities for tasks outside the loaded page', function () {
    $tasks = collect(range(1, 25))
        ->map(fn (int $priority) => createTask($this->user, $priority));

    $this->patchJson(route('tasks.reorder', $tasks[19]), [
        'target_id' => $tasks[0]->id,
    ])->assertNoContent();

    $priorities = Task::where('user_id', $this->user->id)
        ->orderBy('priority')
        ->pluck('priority')
        ->all();

    expect($priorities)->toBe(range(1, 25))
        ->and($tasks[19]->refresh()->priority)->toBe(1)
        ->and($tasks[20]->refresh()->priority)->toBe(21)
        ->and($tasks[24]->refresh()->priority)->toBe(25);
});

it('can filter tasks by project', function () {
    $projectA = createProject($this->user, 'Project A');
    $projectB = createProject($this->user, 'Project B');

    $task = createTask($this->user, 1, $projectA);

    createTask($this->user, 1, $projectB);

    $this->getJson(route('tasks.index', [
        'project_id' => $projectA->id,
    ]))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $task->id);
});

it('returns unassigned tasks when no project is selected', function () {
    $project = createProject($this->user);

    createTask($this->user, 1, $project);

    $task = createTask($this->user);

    $this->getJson(route('tasks.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $task->id)
        ->assertJsonPath('data.0.project_id', null);
});

it('returns an empty list when a project has no tasks', function () {
    $project = createProject($this->user);

    $this->getJson(route('tasks.index', [
        'project_id' => $project->id,
    ]))
        ->assertOk()
        ->assertJsonCount(0, 'data')
        ->assertJsonPath('next_page_url', null);
});

it('validates task creation requests', function (array $payload, string $field) {
    $this->postJson(route('tasks.store'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'missing name' => [[], 'name'],
    'empty name' => [['name' => ''], 'name'],
    'invalid name' => [['name' => 123], 'name'],
    'name too long' => [['name' => str_repeat('a', 256)], 'name'],
    'invalid project' => [['name' => 'Task', 'project_id' => 999999], 'project_id'],
]);

it('validates task update requests', function (mixed $name) {
    $task = createTask($this->user);

    $this->patchJson(route('tasks.update', $task), [
        'name' => $name,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');
})->with([
    'empty name' => [''],
    'null name' => [null],
    'numeric name' => [123],
    'name too long' => [str_repeat('a', 256)],
]);

it('requires a valid target when reordering a task', function () {
    $task = createTask($this->user);

    $this->patchJson(route('tasks.reorder', $task), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('target_id');
});

it('cannot reorder a task against a nonexistent task', function () {
    $task = createTask($this->user);

    $this->patchJson(route('tasks.reorder', $task), [
        'target_id' => 999999,
    ])->assertNotFound();
});

it('requires authentication to access tasks', function () {
    auth()->guard('web')->logout();

    $this->getJson(route('tasks.index'))
        ->assertUnauthorized();

    $this->postJson(route('tasks.store'), [
        'name' => 'Unauthorized Task',
    ])->assertUnauthorized();
});

it('only returns tasks belonging to the authenticated user', function () {
    $anotherUser = User::factory()->create();

    $task = createTask($this->user);

    createTask($anotherUser);

    $this->getJson(route('tasks.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $task->id);
});

it('cannot update another users task', function () {
    $anotherUser = User::factory()->create();

    $task = createTask($anotherUser);
    $originalName = $task->name;

    $this->patchJson(route('tasks.update', $task), [
        'name' => 'Unauthorized Update',
    ])->assertNotFound();

    expect($task->refresh()->name)->toBe($originalName);
});

it('cannot delete another users task', function () {
    $anotherUser = User::factory()->create();

    $task = createTask($anotherUser);

    $this->deleteJson(route('tasks.destroy', $task))
        ->assertNotFound();

    $this->assertModelExists($task);
});

it('cannot reorder another users task', function () {
    $anotherUser = User::factory()->create();

    $task = createTask($anotherUser, 1);
    $target = createTask($anotherUser, 2);

    $this->patchJson(route('tasks.reorder', $task), [
        'target_id' => $target->id,
    ])->assertNotFound();
});

it('cannot access tasks from another users project', function () {
    $anotherUser = User::factory()->create();

    $project = createProject($anotherUser);

    $this->getJson(route('tasks.index', [
        'project_id' => $project->id,
    ]))->assertNotFound();
});

it('cannot create a task under another users project', function () {
    $anotherUser = User::factory()->create();

    $project = createProject($anotherUser);

    $this->postJson(route('tasks.store'), [
        'name' => 'Unauthorized Task',
        'project_id' => $project->id,
    ])->assertNotFound();

    $this->assertDatabaseMissing('tasks', [
        'name' => 'Unauthorized Task',
        'project_id' => $project->id,
    ]);
});
