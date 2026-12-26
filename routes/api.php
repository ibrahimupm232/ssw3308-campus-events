<?php

use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::get('events', [EventController::class, 'index'])->name('events.index');
    Route::get('events/{event}', [EventController::class, 'show'])->whereNumber('event')->name('events.show');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('events', [EventController::class, 'store'])->name('events.store');
        Route::match(['put', 'patch'], 'events/{event}', [EventController::class, 'update'])->whereNumber('event')->name('events.update');
        Route::delete('events/{event}', [EventController::class, 'destroy'])->whereNumber('event')->name('events.destroy');

        Route::post('events/{event}/registrations', [RegistrationController::class, 'store'])->whereNumber('event')->name('registrations.store');
        Route::get('me/registrations', [RegistrationController::class, 'index'])->name('registrations.index');
        Route::get('registrations/{registration}', [RegistrationController::class, 'show'])->whereNumber('registration')->name('registrations.show');
        Route::delete('registrations/{registration}', [RegistrationController::class, 'destroy'])->whereNumber('registration')->name('registrations.destroy');
    });
});
