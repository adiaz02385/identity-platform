<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\AdminController;
use App\Http\Middleware\EnsureIdentityIsActive;
use App\Http\Middleware\EnsureAdministrator;

Route::redirect('/', '/portal');

Route::get('/portal', function (Request $request) {
    $applications = $request->user('identity')
        ->applications()
        ->where('applications.is_active', true)
        ->orderBy('applications.name')
        ->get();

    return view('portal.index', ['applications' => $applications]);
})->middleware(['auth:identity', EnsureIdentityIsActive::class])->name('portal');

Route::middleware(['auth:identity', EnsureIdentityIsActive::class, EnsureAdministrator::class])
    ->prefix('admin')
    ->name('admin.')
    ->controller(AdminController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/users', 'storeUser')->name('users.store');
        Route::post('/organizations', 'storeOrganization')->name('organizations.store');
        Route::post('/applications', 'storeApplication')->name('applications.store');
        Route::post('/assignments', 'assignApplication')->name('assignments.store');
    });
