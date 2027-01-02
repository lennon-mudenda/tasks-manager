<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\CreateProjectRequest;

class ProjectController extends Controller
{
    public function store(CreateProjectRequest $request): JsonResponse
    {
        $project = Project::firstOrCreate([
            'user_id' => $request->user()->id,
            'name' => trim($request->name),
        ]);

        return response()->json(
            $project,
            $project->wasRecentlyCreated ? 201 : 200
        );
    }
}
