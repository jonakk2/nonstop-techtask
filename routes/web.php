<?php

use Illuminate\Support\Facades\Route;

// Serve the Vue SPA shell for every non-API route; Vue Router handles
// client-side routing. No Blade is used for the contact CRUD itself.
Route::view('/{any?}', 'app')->where('any', '^(?!api).*$');
