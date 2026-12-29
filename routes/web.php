<?php

use App\Http\Controllers\AppController;
use Illuminate\Support\Facades\Route;

// Every other address is a page of the Vue app. Unknown API addresses stay a 404.
Route::get('{any}', [AppController::class, 'index'])->where('any', '^(?!api/).*');
