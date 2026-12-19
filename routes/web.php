<?php

use App\Http\Controllers\BorrowRequestController;
use App\Http\Controllers\DamageReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ItemController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

// landing page
Route::get('/', function () {
    return view('welcome');
});

// dashboard (auth required)
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

// protected app routes
Route::middleware('auth')->group(function () {
    // profile routes
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // item catalog CRUD
    Route::resource('items', ItemController::class);

    // borrow request routes
    Route::get('/my-requests', [BorrowRequestController::class, 'myRequests'])->name('borrow-requests.my');
    Route::get('/incoming-requests', [BorrowRequestController::class, 'incoming'])->name('borrow-requests.incoming');
    Route::post('/items/{item}/borrow', [BorrowRequestController::class, 'store'])->name('borrow-requests.store');
    Route::patch('/borrow-requests/{borrowRequest}/cancel', [BorrowRequestController::class, 'cancel'])->name('borrow-requests.cancel');
    Route::patch('/borrow-requests/{borrowRequest}/approve', [BorrowRequestController::class, 'approve'])->name('borrow-requests.approve');
    Route::patch('/borrow-requests/{borrowRequest}/reject', [BorrowRequestController::class, 'reject'])->name('borrow-requests.reject');
    Route::patch('/borrow-requests/{borrowRequest}/pickup', [BorrowRequestController::class, 'markPickedUp'])->name('borrow-requests.pickup');
    Route::patch('/borrow-requests/{borrowRequest}/return', [BorrowRequestController::class, 'confirmReturn'])->name('borrow-requests.return');

    // damage report routes
    Route::get('/damage-reports', [DamageReportController::class, 'index'])->name('damage-reports.index');
    Route::post('/damage-reports', [DamageReportController::class, 'store'])->name('damage-reports.store');
    Route::patch('/damage-reports/{damageReport}/resolve', [DamageReportController::class, 'resolve'])->name('damage-reports.resolve');
});

// breeze auth routes
require __DIR__.'/auth.php';
