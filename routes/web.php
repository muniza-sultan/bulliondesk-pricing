<?php

use Illuminate\Support\Facades\Route;

// This is a backend service with no UI of its own beyond its API docs, so
// the root just sends visitors straight there instead of showing a
// duplicate/unrelated landing page.
Route::redirect('/', '/docs');

Route::get('/docs', function () {
    return view('api-docs');
});
