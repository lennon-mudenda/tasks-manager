<?php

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

it('can create a project', function () {
    $this->postJson(route('projects.store'), [
        'name' => 'Laravel Application',
    ])
        ->assertSuccessful()
        ->assertJsonPath('name', 'Laravel Application');

    $this->assertDatabaseHas('projects', [
        'name' => 'Laravel Application',
        'user_id' => $this->user->id,
    ]);
});

it('does not create duplicate projects for the same user', function () {
    $payload = ['name' => 'Laravel Application'];

    $first = $this->postJson(route('projects.store'), $payload)
        ->assertSuccessful();

    $second = $this->postJson(route('projects.store'), $payload)
        ->assertSuccessful();

    expect($first->json('id'))->toBe($second->json('id'));

    $this->assertDatabaseCount('projects', 1);
});

it('allows different users to have projects with the same name', function () {
    $anotherUser = User::factory()->create();

    Project::create([
        'name' => 'Laravel Application',
        'user_id' => $anotherUser->id,
    ]);

    $this->postJson(route('projects.store'), [
        'name' => 'Laravel Application',
    ])->assertSuccessful();

    $this->assertDatabaseCount('projects', 2);
});

it('validates project creation requests', function (mixed $name) {
    $this->postJson(route('projects.store'), [
        'name' => $name,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');
})->with([
    'empty name' => [''],
    'null name' => [null],
    'invalid name' => [123],
    'name too long' => [str_repeat('a', 256)],
]);
