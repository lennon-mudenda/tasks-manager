<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\DashboardController;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');

    Route::patch('/tasks/{task}/reorder', [TaskController::class, 'reorder'])->name('tasks.reorder');

    Route::apiResource('tasks', TaskController::class)->except(['show']);
});

require __DIR__.'/settings.php';
