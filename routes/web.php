<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

// Public portfolio.
Route::get('/', [ProjectController::class, 'portfolio'])
    ->name('home');

// Contact form, open to visitors.
Route::post('/contact', [MessageController::class, 'store'])
    ->name('contact.store');

// Admin area.
Route::middleware(['auth', 'can:manage-portfolio'])->group(function () {
    Route::get('dashboard', DashboardController::class)
        ->name('dashboard');

    // List all projects.
    Route::get('/admin/projects', [ProjectController::class, 'index'])
        ->name('admin.projects.index');

    // Display the create project form.
    Route::get('/admin/projects/create', [ProjectController::class, 'create'])
        ->name('admin.projects.create');

    // Save a new project.
    Route::post('/admin/projects', [ProjectController::class, 'store'])
        ->name('admin.projects.store');

    // Display the edit project form.
    Route::get('/admin/projects/{project}/edit', [ProjectController::class, 'edit'])
        ->name('admin.projects.edit');

    // Update an existing project.
    Route::put('/admin/projects/{project}', [ProjectController::class, 'update'])
        ->name('admin.projects.update');

    // Delete an existing project.
    Route::delete('/admin/projects/{project}', [ProjectController::class, 'destroy'])
        ->name('admin.projects.destroy');

    // Private inbox.
    Route::get('/admin/messages', [MessageController::class, 'index'])
        ->name('admin.messages.index');

    Route::patch('/admin/messages/{message}/read', [MessageController::class, 'markAsRead'])
        ->name('admin.messages.read');
});

require __DIR__.'/settings.php';