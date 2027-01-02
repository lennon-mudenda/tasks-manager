<?php

namespace App\Http\Controllers;

use DB;
use App\Models\Task;
use App\Models\User;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\CreateTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use Illuminate\Database\Eloquent\Builder;

class TaskController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'project_id' => ['nullable', 'integer'],
        ]);

        $userId = $request->user()->id;
        $projectId = $validated['project_id'] ?? null;

        $this->checkProject($userId, $projectId);

        return response()->json(
            $this->tasks($userId, $projectId)
                ->orderBy('priority')
                ->orderBy('id')
                ->simplePaginate(20)
                ->withQueryString()
        );
    }

    public function store(CreateTaskRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $userId = $request->user()->id;
        $projectId = $validated['project_id'] ?? null;

        $task = DB::transaction(function () use (
            $validated,
            $userId,
            $projectId
        ) {
            $this->lockUser($userId);
            $this->checkProject($userId, $projectId);

            $priority = $this->tasks($userId, $projectId)->max('priority') ?? 0;

            return Task::create([
                'user_id' => $userId,
                'project_id' => $projectId,
                'name' => $validated['name'],
                'priority' => $priority + 1,
            ]);
        });

        return response()->json($task, 201);
    }

    public function update(UpdateTaskRequest $request, Task $task): JsonResponse
    {
        $task = Task::where('user_id', $request->user()->id)
            ->findOrFail($task->id);

        $task->update([
            'name' => $request->validated('name'),
        ]);

        return response()->json($task->fresh());
    }

    public function destroy(Request $request, Task $task): Response
    {
        $userId = $request->user()->id;

        DB::transaction(function () use ($userId, $task) {
            $this->lockUser($userId);

            $task = Task::where('user_id', $userId)
                ->findOrFail($task->id);

            $priority = $task->priority;
            $projectId = $task->project_id;

            $task->delete();

            // Close the gap left by the deleted task.
            $this->tasks($userId, $projectId)
                ->where('priority', '>', $priority)
                ->decrement('priority');
        });

        return response()->noContent();
    }

    public function reorder(Request $request, Task $task): Response
    {
        $validated = $request->validate([
            'target_id' => ['required', 'integer'],
        ]);

        $userId = $request->user()->id;

        DB::transaction(function () use (
            $userId,
            $task,
            $validated
        ) {
            $this->lockUser($userId);

            $task = Task::where('user_id', $userId)
                ->findOrFail($task->id);

            $target = $this->tasks($userId, $task->project_id)
                ->whereKey($validated['target_id'])
                ->firstOrFail();

            $oldPriority = $task->priority;
            $newPriority = $target->priority;

            if ($oldPriority === $newPriority) {
                return;
            }

            if ($oldPriority > $newPriority) {
                // Moving the task upwards.
                $this->tasks($userId, $task->project_id)
                    ->where('priority', '>=', $newPriority)
                    ->where('priority', '<', $oldPriority)
                    ->increment('priority');
            } else {
                // Moving the task downwards.
                $this->tasks($userId, $task->project_id)
                    ->where('priority', '>', $oldPriority)
                    ->where('priority', '<=', $newPriority)
                    ->decrement('priority');
            }

            $task->update([
                'priority' => $newPriority,
            ]);
        });

        return response()->noContent();
    }

    /**
     * @return Builder<Task>
     */
    private function tasks(int $userId, ?int $projectId): Builder
    {
        return Task::query()
            ->where('user_id', $userId)
            ->where('project_id', $projectId);
    }

    private function checkProject(int $userId, ?int $projectId): void {
        if ($projectId !== null) {
            Project::where('user_id', $userId)
                ->findOrFail($projectId);
        }
    }

    private function lockUser(int $userId): void
    {
        User::whereKey($userId)
            ->lockForUpdate()
            ->firstOrFail();
    }
}
