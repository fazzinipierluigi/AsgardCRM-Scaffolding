<?php

use Illuminate\Support\Facades\Route;

// Login, logout, install/update wizard, admin CRUD, and the whole
// entity/workflow/calendar/documenti/webmail engine are all provided
// by fazzinipierluigi/asgardcrm's own routes/web.php (loaded from
// AsgardCRMServiceProvider::boot()). Only the dashboard — a documented
// host contract, same as resources/views/layouts/*.blade.php — lives
// here.

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    Route::get('dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});
