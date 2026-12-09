<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Auth::routes();
use App\Http\Controllers\Auth\LoginController;

// Common login routes
Route::get('/login', [LoginController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [LoginController::class, 'login'])
    ->name('login.submit');

Route::post('/logout', [LoginController::class, 'logout'])
    ->name('logout');

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');
 


// Admin routes
Route::middleware(['auth', 'role:admin'])
    
    ->group(function () {

        Route::get('/admin/dashboard', function () {
            return view('admin.dashboard');
        })->name('dashboard');

Route::get('/emplist', [App\Http\Controllers\AdminController::class, 'index'])->name('emplist');
 Route::get('/addemp', [App\Http\Controllers\AdminController::class, 'create'])->name('addemp');
  Route::post('/saveemp', [App\Http\Controllers\AdminController::class, 'store'])->name('saveemp');

  Route::get('/empedit/{id}', [App\Http\Controllers\AdminController::class, 'edit'])->name('empedit');

    Route::put('/updateemp/{id}', [App\Http\Controllers\AdminController::class, 'update'])->name('updateemp');
    Route::put('/empdelete/{id}', [App\Http\Controllers\AdminController::class, 'destroy'])->name('empdelete');


    });


// Employee routes
Route::middleware(['auth', 'role:employee'])
    
    ->group(function () {

        Route::get('/demployee/ashboard', function () {
            return view('employee.dashboard');
        })->name('dashboard');

    });