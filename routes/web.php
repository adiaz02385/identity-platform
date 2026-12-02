<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\OrganizationAdminController;
use App\Http\Controllers\ProfileController;
use App\Http\Middleware\EnsureOrganizationAdministrator;
use App\Http\Middleware\EnsureIdentityIsActive;
use App\Http\Middleware\EnsureAdministrator;
use App\Models\PlatformSetting;

Route::redirect('/', '/portal');

Route::get('/profile', [ProfileController::class, 'index'])
    ->middleware(['auth:identity', EnsureIdentityIsActive::class])
    ->name('profile');

Route::post('/profile/password', [ProfileController::class, 'updatePassword'])
    ->middleware(['auth:identity', EnsureIdentityIsActive::class, 'throttle:5,1'])
    ->name('profile.password.update');

Route::get('/portal', function (Request $request) {
    $user = $request->user('identity');
    $applications = \App\Models\ApplicationAssignment::query()
        ->with(['application', 'organization'])
        ->where('user_id', $user->id)
        ->whereHas('application', fn ($query) => $query->where('is_active', true))
        ->where(function ($query) use ($user): void {
            $query->whereNull('organization_id')
                ->orWhereHas('organization', fn ($organization) => $organization
                    ->where('organizations.is_active', true)
                    ->whereHas('users', fn ($membership) => $membership->whereKey($user->id))
                    ->whereHas('applications', fn ($enabled) => $enabled->whereColumn('applications.id', 'application_assignments.application_id')
                        ->where('organization_application.is_active', true)));
        })
        ->get()
        ->unique(fn ($assignment) => $assignment->application_id.'|'.($assignment->organization_id ?? 'global'))
        ->values();

    return view('portal.index', [
        'applications' => $applications,
        'platformSetting' => PlatformSetting::current(),
        'organizations' => $user->organizations()->where('organizations.is_active', true)->orderBy('organizations.name')->get(),
    ]);
})->middleware(['auth:identity', EnsureIdentityIsActive::class])->name('portal');

Route::middleware(['auth:identity', EnsureIdentityIsActive::class, EnsureOrganizationAdministrator::class])
    ->prefix('organizations/{organization}/admin')
    ->name('organization-admin.')
    ->controller(OrganizationAdminController::class)
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/members', 'addMember')->name('members.store');
        Route::put('/members/{user}/role', 'updateMemberRole')->name('members.role');
        Route::delete('/members/{user}', 'removeMember')->name('members.destroy');
        Route::post('/assignments', 'assignApplication')->name('assignments.store');
        Route::delete('/assignments/{assignment}', 'revokeApplication')->name('assignments.destroy');
    });

Route::middleware(['auth:identity', EnsureIdentityIsActive::class, EnsureAdministrator::class])
    ->prefix('admin')
    ->name('admin.')
    ->controller(AdminController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/platform-settings', 'updatePlatformSettings')->name('platform-settings.update');
        Route::post('/users', 'storeUser')->name('users.store');
        Route::put('/users/{user}', 'updateUser')->name('users.update');
        Route::post('/organizations', 'storeOrganization')->name('organizations.store');
        Route::put('/organizations/{organization}', 'updateOrganization')->name('organizations.update');
        Route::post('/applications', 'storeApplication')->name('applications.store');
        Route::put('/applications/{application}', 'updateApplication')->name('applications.update');
        Route::post('/assignments', 'assignApplication')->name('assignments.store');
    });
