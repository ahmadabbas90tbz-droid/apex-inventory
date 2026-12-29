<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Serve index.html for any route that is not API
Route::get('{any}', function () {
    $path = public_path('index.html');
    if (file_exists($path)) {
        return file_get_contents($path);
    }
    return response('Frontend Entrypoint (index.html) not found in public folder. Please build/copy the frontend.', 404);
})->where('any', '.*');
