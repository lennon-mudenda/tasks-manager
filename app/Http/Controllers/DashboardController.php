<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;
use App\Models\Project;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render(
            'dashboard',
            [
                'projects' => Project::where('user_id', $request->user()->id)
                    ->orderBy('name')
                    ->get(['id', 'name']),
            ]
        );
    }
}
