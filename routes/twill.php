<?php

use A17\Twill\Http\Middleware\ValidateBackHistory;
use Etdv\Wcms\Http\Controllers\IconCatalogController;
use Illuminate\Support\Facades\Route;

// The catalog is a cacheable JSON resource, so it skips the admin's no-cache back-history headers.
Route::get('wcms/icons', IconCatalogController::class)
    ->name('wcms.icons.index')
    ->withoutMiddleware(ValidateBackHistory::class);
