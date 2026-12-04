<?php

use App\Http\Controllers\AdvisorController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

// Login routing
Route::view('/login', 'auth.login')->middleware('guest')->name('login');

// Dashbord routing
Route::get('/', [DashboardController::class, 'index'])
    ->name('dashboard');

// Register routing
Route::view('/register', 'auth.register')
    ->middleware('guest')
    ->name('register');

// About us page routing
Route::view('/about', 'about')->name('about');


Route::get('/advisor/history', [AdvisorController::class, 'history'])
    ->middleware('auth')
    ->name('advisor.history');

Route::post('/advisor/chat', [AdvisorController::class, 'chat'])
    ->middleware(['auth', 'throttle:10,1'])
    ->name('advisor.chat');

Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
Route::get('/goals', [GoalController::class, 'index'])->name('goals.index');

Route::middleware('auth')->group(function () {

    Route::controller(TransactionController::class)
        ->prefix('transactions')
        ->name('transactions.')
        ->group(function () {
            Route::post('/', 'store')->name('store');
            Route::post('/{id}', 'update')->whereNumber('id')->name('update');
            Route::post('/{id}/delete', 'destroy')->whereNumber('id')->name('destroy');
        });


    Route::controller(GoalController::class)
        ->prefix('goals')
        ->name('goals.')
        ->group(function () {
            Route::post('/overall', 'saveOverall')->name('overall');
            Route::post('/category', 'saveCategory')->name('category');
        });


    Route::controller(ProfileController::class)->group(function () {
        Route::get('/profile', 'show')->name('profile');
        Route::post('/profile/name', 'updateName')->name('profile.name');

        Route::post('/accounts', 'storeAccount')->name('accounts.store');
        Route::post('/accounts/{id}', 'updateAccount')->whereNumber('id')->name('accounts.update');
        Route::post('/accounts/{id}/delete', 'destroyAccount')->whereNumber('id')->name('accounts.destroy');

        Route::post('/categories', 'storeCategory')->name('categories.store');
        Route::post('/categories/delete', 'destroyCategory')->name('categories.destroy');
    });
});


Route::controller(AuthController::class)
    ->prefix('auth')
    ->name('auth.')
    ->group(function () {
        Route::post('/login', 'login')->middleware('throttle:5,1')->name('login');
        Route::post('/signup', 'signup')->middleware('throttle:5,1')->name('signup');
        Route::post('/logout', 'logout')->name('logout');
    });
