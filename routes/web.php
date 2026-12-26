<?php

use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\ExplorerController;
use App\Http\Controllers\MyRegistrationController;
use App\Http\Controllers\Organizer\EventController as OrganizerEventController;
use App\Http\Controllers\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventController::class, 'show'])
    ->whereNumber('event')
    ->name('events.show');
Route::get('/events/{event}/availability', [EventController::class, 'availability'])
    ->whereNumber('event')
    ->name('events.availability');

Route::get('/explorer', [ExplorerController::class, 'show'])->name('explorer');
Route::get('/explorer/events', [ExplorerController::class, 'events'])->name('explorer.events');

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');

    Route::post('/registrations', [RegistrationController::class, 'store'])->name('registrations.store');
    Route::get('/my/registrations', [MyRegistrationController::class, 'index'])->name('my.registrations');

    Route::prefix('organizer')->name('organizer.')->middleware('can:manage,App\Models\Event')->group(function () {
        Route::resource('events', OrganizerEventController::class)->whereNumber('event');
    });
});
