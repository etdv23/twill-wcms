<?php

use A17\Twill\Facades\TwillRoutes;
use Etdv\Wcms\Twill\Capsules\Menus\Http\Controllers\MenuMenuItemController;
use Illuminate\Support\Facades\Route;

TwillRoutes::module('menus');

// Twill's generated submodule custom routes omit the parent parameter, so MenuItem actions that
// receive IDs in the request body are registered under the owning Menu before the resource routes.
Route::prefix('menus/{menu}/menuItems')
    ->whereNumber('menu')
    ->name('menus.menuItems.')
    ->controller(MenuMenuItemController::class)
    ->group(function (): void {
        Route::post('reorder', 'reorder')->name('reorder');
        Route::put('restore', 'restore')->name('restore');
        Route::put('forceDelete', 'forceDelete')->name('forceDelete');
        Route::post('bulkDelete', 'bulkDelete')->name('bulkDelete');
        Route::post('bulkRestore', 'bulkRestore')->name('bulkRestore');
        Route::post('bulkForceDelete', 'bulkForceDelete')->name('bulkForceDelete');
    });

TwillRoutes::module('menus.menuItems', ['only' => []]);
