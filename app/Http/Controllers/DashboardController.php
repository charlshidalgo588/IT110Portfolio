<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return Inertia::render('Dashboard', [
            // All columns, so the image data reaches the dashboard cards
            'projects' => Project::latest()->get(),
            'userCount' => User::count(),
            'system' => [
                'Laravel' => app()->version(),
                'PHP' => PHP_VERSION,
                'Environment' => app()->environment(),
                'Database' => config('database.default'),
            ],
        ]);
    }
}