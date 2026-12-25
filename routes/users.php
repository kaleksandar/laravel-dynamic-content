<?php

use DynamicContent\Http\Controllers\InvitationController;
use DynamicContent\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware([...config('dynamic-content.users.middleware'), 'can:manage-users'])
    ->prefix(config('dynamic-content.users.prefix'))
    ->name('users.')
    ->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('{user}/edit', [UserController::class, 'edit'])->whereNumber('user')->name('edit');
        Route::match(['put', 'patch'], '{user}', [UserController::class, 'update'])->whereNumber('user')->name('update');
        Route::delete('{user}', [UserController::class, 'destroy'])->whereNumber('user')->name('destroy');
        Route::post('{user}/invitation', [InvitationController::class, 'store'])->whereNumber('user')->name('invite');
    });

// Opened from the invitation email: the signed link is checked by the controller.
Route::middleware('web')->group(function () {
    Route::get('invitation/{user}', [InvitationController::class, 'edit'])->name('invitation.edit');
    Route::post('invitation/{user}', [InvitationController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('invitation.update');
});
