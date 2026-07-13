<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// Public Routes (Bisa diakses tanpa login)
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show');

// Dashboard Utama (User Terverifikasi)
Route::get('/dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

// ========================================================
// 1. CATEGORY ROUTES (Tetap Asli, Tidak Mengubah File Lain)
// ========================================================
Route::prefix('admin')->name('categories.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/categories', [CategoryController::class, 'index'])->name('index'); // categories.index
    Route::post('/categories', [CategoryController::class, 'store'])->name('store'); // categories.store
    Route::put('/categories/{id}', [CategoryController::class, 'update'])->name('update'); // categories.update
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->name('destroy'); // categories.destroy
});

// ========================================================
// 2. EVENT ROUTES (Baru, Menggunakan Prefix admin.events)
// ========================================================
Route::prefix('admin')->name('admin.events.')->middleware(['auth', 'verified'])->group(function () {
    Route::get('/events', [EventController::class, 'index'])->name('index');       // admin.events.index
    Route::get('/events/create', [EventController::class, 'create'])->name('create'); // admin.events.create
    Route::post('/events', [EventController::class, 'store'])->name('store');       // admin.events.store

    Route::delete('/events/bulk-delete', [EventController::class, 'bulkDestroy'])->name('bulkDelete');    //Challenge 2: Bulk Delete
    Route::post('/events/{event}/clone', [EventController::class, 'clone'])->name('clone');   //Challenge 4: Clone Event

    Route::get('/events/{event}/edit', [EventController::class, 'edit'])->name('edit'); // admin.events.edit
    Route::put('/events/{event}', [EventController::class, 'update'])->name('update'); // admin.events.update
    Route::delete('/events/{event}', [EventController::class, 'destroy'])->name('destroy'); // admin.events.destroy
});

// Profile Routes (User Terautentikasi)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';