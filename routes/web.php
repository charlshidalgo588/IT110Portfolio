
<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ProjectController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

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

    Route::get('/admin/projects', [ProjectController::class, 'index'])
        ->name('admin.projects.index');

    Route::get('/admin/projects/create', [ProjectController::class, 'create'])
        ->name('admin.projects.create');

    Route::post('/admin/projects', [ProjectController::class, 'store'])
        ->name('admin.projects.store');

    Route::get('/admin/projects/{project}/edit', [ProjectController::class, 'edit'])
        ->name('admin.projects.edit');

    Route::put('/admin/projects/{project}', [ProjectController::class, 'update'])
        ->name('admin.projects.update');

    Route::delete('/admin/projects/{project}', [ProjectController::class, 'destroy'])
        ->name('admin.projects.destroy');

    Route::get('/admin/messages', [MessageController::class, 'index'])
        ->name('admin.messages.index');

    Route::patch('/admin/messages/{message}/read', [MessageController::class, 'markAsRead'])
        ->name('admin.messages.read');
});

// TEMPORARY DATABASE IMPORT ROUTE.
// Remove this route after the database has been imported.
Route::post('/temporary-db-import', function (Request $request) {
    $expectedToken = config('app.db_import_token');
    $providedToken = $request->header('X-Import-Token');

    abort_unless(
        is_string($expectedToken) &&
        $expectedToken !== '' &&
        is_string($providedToken) &&
        hash_equals($expectedToken, $providedToken),
        403
    );

    $request->validate([
        'database' => ['required', 'file', 'max:2048'],
    ]);

    $uploadedFile = $request->file('database');
    $temporaryPath = $uploadedFile->getRealPath();

    abort_unless($temporaryPath !== false, 422, 'Invalid uploaded file.');

    try {
        $sqlite = new PDO('sqlite:' . $temporaryPath);
        $sqlite->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $result = $sqlite->query('PRAGMA integrity_check')->fetchColumn();

        $sqlite = null;
    } catch (\Throwable $e) {
        abort(422, 'The uploaded file is not a valid SQLite database.');
    }

    abort_unless($result === 'ok', 422, 'SQLite integrity check failed.');

    $directory = '/app/storage/database';
    $destination = $directory . '/database.sqlite';
    $newDatabase = $directory . '/database.sqlite.new';

    $backup = $directory . '/database-backup-'
        . date('Ymd-His') . '-' . Str::random(6) . '.sqlite';

    File::ensureDirectoryExists($directory);

    if (File::exists($destination)) {
        abort_unless(
            File::copy($destination, $backup),
            500,
            'Could not create the database backup.'
        );
    }

    abort_unless(
        File::copy($temporaryPath, $newDatabase),
        500,
        'Could not copy the uploaded database.'
    );

    if (!rename($newDatabase, $destination)) {
        File::delete($newDatabase);
        abort(500, 'Could not install the uploaded database. Backup preserved.');
    }

    return response()->json([
        'message' => 'Database imported successfully.',
        'backup' => File::exists($backup) ? basename($backup) : null,
    ]);
})->name('temporary-db-import');

require __DIR__.'/settings.php';
