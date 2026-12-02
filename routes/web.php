<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ComplaintController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FarmerController;
use App\Http\Controllers\InterventionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\RedirectToRouteController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SystemLogController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\WorksheetColumnController;
use App\Http\Controllers\WorksheetController;
use App\Http\Controllers\WorksheetDataController;
use App\Http\Controllers\WorksheetImportController;
use App\Http\Controllers\WorksheetRecordController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Root Redirect
|--------------------------------------------------------------------------
*/
// Route::redirect is closure-free, so `php artisan route:cache` works in
// production. However its underlying RedirectController emits a root-relative
// Location header that drops the app's base path on subdirectory / WAMP
// deployments (browser lands on the host root and the server answers 404).
// Redirecting to the named routes above keeps the Location absolute, so the
// base path survives and `route:cache` still works. Pointing both the root and
// the legacy dashboards here keeps old bookmarks functional.
Route::any('/', RedirectToRouteController::class)->defaults('redirect_route', 'login');
Route::any('/admin/dashboard', RedirectToRouteController::class)->defaults('redirect_route', 'dashboard')->name('admin.dashboard');
Route::any('/staff/dashboard', RedirectToRouteController::class)->defaults('redirect_route', 'dashboard')->name('staff.dashboard');

/*
|--------------------------------------------------------------------------
| Auth Protected Routes — all behind the auth middleware
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboards
    |--------------------------------------------------------------------------
    */
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    // AJAX global search (json) — name / RSBSA / barangay
    Route::get('/dashboard/search', [DashboardController::class, 'search'])
        ->name('dashboard.search');

    // Barangay ranking export
    Route::get('/dashboard/ranking/export/csv',
        [DashboardController::class, 'exportRankingCsv'])
        ->name('dashboard.ranking.export-csv');

    Route::get('/dashboard/ranking/export/pdf',
        [DashboardController::class, 'exportRankingPdf'])
        ->name('dashboard.ranking.export-pdf');

    /*
    |--------------------------------------------------------------------------
    | User Profile
    |--------------------------------------------------------------------------
    */
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    /*
    |--------------------------------------------------------------------------
    | Farmers
    |--------------------------------------------------------------------------
    */
    // Viewing and creating/editing farmers is open to any authenticated
    // staff account; destroy and resolve-duplicate are destructive (permanent
    // record loss / side effects on other records), so those stay admin-only.
    Route::get('/farmers/generate-rsbsa', [FarmerController::class, 'generateRsbsa'])
        ->name('farmers.generate-rsbsa');

    // Static farmer routes must be registered before the resource so words
    // such as "export" and "archive" are never captured as a farmer id.
    Route::get('/farmers/export', [FarmerController::class, 'exportExcel'])
        ->name('farmers.export');

    Route::post('/farmers/import/preview', [FarmerController::class, 'previewImport'])
        ->name('farmers.import.preview');

    Route::post('/farmers/import', [FarmerController::class, 'importExcel'])
        ->name('farmers.import');

    Route::patch('/farmers/archive', [FarmerController::class, 'archiveSelected'])
        ->name('farmers.archive')
        ->middleware('role:admin,staff');

    Route::patch('/farmers/restore', [FarmerController::class, 'restoreSelected'])
        ->name('farmers.restore')
        ->middleware('role:admin,staff');

    Route::delete('/farmers/delete-selected', [FarmerController::class, 'destroySelected'])
        ->name('farmers.destroy-selected')
        ->middleware('role:admin');

    Route::resource('farmers', FarmerController::class)
        ->except(['destroy']);

    Route::delete('/farmers/{farmer}', [FarmerController::class, 'destroy'])
        ->name('farmers.destroy')
        ->middleware('role:admin');

    Route::patch(
        '/farmers/{farmer}/resolve-duplicate',
        [FarmerController::class, 'resolveDuplicate']
    )->name('farmers.resolve-duplicate')
        ->middleware('role:admin,staff');

    /*
    |--------------------------------------------------------------------------
    | Trash (Admin Only)
    |--------------------------------------------------------------------------
    */
    // The Trash holds soft-deleted farmer records for 30 days before the
    // scheduled purge removes them. Restore, Undo and permanent deletion are
    // all destructive, so the whole area stays admin-only — the same role
    // model already used by farmers.destroy above.
    Route::get('/trash', [TrashController::class, 'index'])
        ->name('trash.index')
        ->middleware('role:admin');

    Route::post('/trash/undo', [TrashController::class, 'undo'])
        ->name('trash.undo')
        ->middleware('role:admin');

    Route::post('/trash/{farmer}/restore', [TrashController::class, 'restore'])
        ->name('trash.restore')
        ->middleware('role:admin');

    Route::delete('/trash/{farmer}/force-delete', [TrashController::class, 'forceDelete'])
        ->name('trash.force-delete')
        ->middleware('role:admin');

    /*
    |--------------------------------------------------------------------------
    | Interventions
    |--------------------------------------------------------------------------
    */
    // Same pattern as farmers — destroy is admin-only, the rest is open to staff
    Route::resource('interventions', InterventionController::class)
        ->except(['destroy']);

    // JSON autocomplete for the intervention farmer selector. Searching here
    // instead of loading every farmer rows scales to 10k+ records.
    Route::get('/interventions/farmers/search',
        [InterventionController::class, 'searchFarmers'])
        ->name('interventions.farmers.search');

    Route::delete('/interventions/{intervention}', [InterventionController::class, 'destroy'])
        ->name('interventions.destroy')
        ->middleware('role:admin');

    /*
    |--------------------------------------------------------------------------
    | Farmer Complaints
    |--------------------------------------------------------------------------
    */
    // JSON lookup for the registration form: verifies the selected farmer and
    // returns their intervention history. Declared before the resource routes
    // so it is not swallowed by the show route.
    Route::get('/complaints/farmer-lookup',
        [ComplaintController::class, 'lookupFarmer'])
        ->name('complaints.farmer-lookup');

    Route::resource('complaints', ComplaintController::class)
        ->except(['destroy']);

    Route::post('/complaints/{complaint}/assign',
        [ComplaintController::class, 'assign'])
        ->name('complaints.assign');

    Route::post('/complaints/{complaint}/updates',
        [ComplaintController::class, 'storeUpdate'])
        ->name('complaints.updates.store');

    Route::post('/complaints/{complaint}/verify',
        [ComplaintController::class, 'verify'])
        ->name('complaints.verify');

    Route::patch('/complaints/{complaint}/status',
        [ComplaintController::class, 'updateStatus'])
        ->name('complaints.status.update');

    Route::post('/complaints/{complaint}/resolve',
        [ComplaintController::class, 'resolve'])
        ->name('complaints.resolve');

    // Archiving a complaint keeps its history, but is still admin-only so the
    // existing role model is preserved.
    Route::delete('/complaints/{complaint}',
        [ComplaintController::class, 'destroy'])
        ->name('complaints.destroy')
        ->middleware('role:admin');

    /*
    |--------------------------------------------------------------------------
    | Master Lists (Programs, Worksheets and Records)
    |--------------------------------------------------------------------------
    */
    // Program creation and worksheet/record editing are data-entry tasks, so
    // they stay open to both authenticated roles. Archiving and deletion are
    // destructive and therefore admin-only, matching the existing role model.
    // Program Trash routes must be registered before /programs/{program} so
    // "trash" is never captured as a program id.
    Route::get('/programs', [ProgramController::class, 'index'])
        ->name('programs.index');

    Route::middleware('role:admin')->group(function () {
        Route::get('/programs/trash', [ProgramController::class, 'trash'])
            ->name('programs.trash');
        Route::post('/programs/trash/{program}/restore', [ProgramController::class, 'restoreFromTrash'])
            ->name('programs.trash.restore');
        Route::delete('/programs/trash/{program}/force-delete', [ProgramController::class, 'forceDelete'])
            ->name('programs.trash.force-delete');
    });

    Route::middleware('role:admin,staff')->group(function () {
        Route::get('/programs/create', [ProgramController::class, 'create'])
            ->name('programs.create');

        Route::post('/programs', [ProgramController::class, 'store'])
            ->name('programs.store');

        Route::get('/programs/{program}/edit', [ProgramController::class, 'edit'])
            ->name('programs.edit');

        Route::patch('/programs/{program}', [ProgramController::class, 'update'])
            ->name('programs.update');

        Route::post('/programs/{program}/worksheets', [WorksheetController::class, 'store'])
            ->name('worksheets.store');

        Route::patch('/worksheets/{worksheet}', [WorksheetController::class, 'update'])
            ->name('worksheets.update');

        Route::post('/worksheets/{worksheet}/columns', [WorksheetColumnController::class, 'store'])
            ->name('worksheet-columns.store');

        Route::patch('/worksheet-columns/{column}', [WorksheetColumnController::class, 'update'])
            ->name('worksheet-columns.update');

        Route::patch('/worksheet-columns/{column}/move', [WorksheetColumnController::class, 'move'])
            ->name('worksheet-columns.move');

        Route::post('/worksheets/{worksheet}/records', [WorksheetRecordController::class, 'store'])
            ->name('worksheet-records.store');

        Route::patch('/worksheet-records/{record}', [WorksheetRecordController::class, 'update'])
            ->name('worksheet-records.update');

        Route::delete('/worksheet-records/{record}', [WorksheetRecordController::class, 'destroy'])
            ->name('worksheet-records.destroy');

        Route::post('/worksheets/{worksheet}/import', [WorksheetImportController::class, 'store'])
            ->name('worksheets.import');

        Route::get('/worksheets/import/{token}', [WorksheetImportController::class, 'show'])
            ->where('token', '[A-Za-z0-9]{40}')
            ->name('worksheets.import.preview');

        Route::post('/worksheets/import/{token}', [WorksheetImportController::class, 'commit'])
            ->where('token', '[A-Za-z0-9]{40}')
            ->name('worksheets.import.commit');

        Route::delete('/worksheets/import/{token}', [WorksheetImportController::class, 'destroy'])
            ->where('token', '[A-Za-z0-9]{40}')
            ->name('worksheets.import.destroy');
    });

    Route::get('/programs/{program}', [ProgramController::class, 'show'])
        ->name('programs.show');

    Route::get('/worksheets/{worksheet}', [WorksheetController::class, 'show'])
        ->name('worksheets.show');

    Route::get('/worksheets/{worksheet}/export', [WorksheetDataController::class, 'export'])
        ->name('worksheets.export');

    Route::middleware('role:admin')->group(function () {
        Route::patch('/programs/{program}/archive', [ProgramController::class, 'archive'])
            ->name('programs.archive');

        Route::patch('/programs/{program}/restore', [ProgramController::class, 'restore'])
            ->name('programs.restore');

        Route::patch('/programs/{program}/move-to-trash', [ProgramController::class, 'moveToTrash'])
            ->name('programs.move-to-trash');

        Route::patch('/worksheets/{worksheet}/archive', [WorksheetController::class, 'archive'])
            ->name('worksheets.archive');

        Route::patch('/worksheets/{worksheet}/restore', [WorksheetController::class, 'restore'])
            ->name('worksheets.restore');

        Route::delete('/worksheets/{worksheet}', [WorksheetController::class, 'destroy'])
            ->name('worksheets.destroy');

        Route::delete('/worksheet-columns/{column}', [WorksheetColumnController::class, 'destroy'])
            ->name('worksheet-columns.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Reports
    |--------------------------------------------------------------------------
    */
    Route::get('/reports', [ReportController::class, 'index'])
        ->name('reports.index');

    Route::get('/reports/farmers/preview', [ReportController::class, 'previewFarmers'])
        ->name('reports.farmers.preview');

    Route::get('/reports/farmers/xlsx', [ReportController::class, 'exportFarmersExcel'])
        ->name('reports.farmers.xlsx');

    Route::get('/reports/interventions/preview', [ReportController::class, 'previewInterventions'])
        ->name('reports.interventions.preview');

    Route::get('/reports/interventions/pdf', [ReportController::class, 'exportInterventionsPdf'])
        ->name('reports.interventions.pdf');

    // ── Notifications ────────────────────────────────
    Route::prefix('notifications')->name('notifications.')
        ->group(function () {

            Route::get('/',
                [NotificationController::class, 'index'])
                ->name('index');

            Route::post('/mark-all-read',
                [NotificationController::class, 'markAllRead'])
                ->name('mark-all-read');

            Route::patch('/{notification}/read',
                [NotificationController::class, 'markRead'])
                ->name('read');

            Route::delete('/{notification}',
                [NotificationController::class, 'destroy'])
                ->name('destroy');

            // Admin only — sending manual notifications
            Route::middleware('role:admin')->group(function () {
                Route::get('/create',
                    [NotificationController::class, 'create'])
                    ->name('create');
                Route::post('/',
                    [NotificationController::class, 'store'])
                    ->name('store');
            });

        });

    /*
    |--------------------------------------------------------------------------
    | Accounts (Admin Only)
    |--------------------------------------------------------------------------
    */
    Route::resource('accounts', AccountController::class)
        ->except(['show'])
        ->middleware('role:admin');

    /*
    |--------------------------------------------------------------------------
    | System Logs (Admin Only)
    |--------------------------------------------------------------------------
    */
    Route::get('/system-logs', [SystemLogController::class, 'index'])
        ->name('system-logs.index')
        ->middleware('role:admin');

    Route::get('/system-logs/archived', [SystemLogController::class, 'archived'])
        ->name('system-logs.archived')
        ->middleware('role:admin');

    Route::post('/system-logs/archive', [SystemLogController::class, 'archive'])
        ->name('system-logs.archive')
        ->middleware('role:admin');

});

require __DIR__.'/auth.php';
