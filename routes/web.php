<?php

use App\Http\Controllers\ProfileController;
use App\Models\User;
use App\View\Presenters\WelcomePagePresenter;
use Illuminate\Support\Facades\Route;

Route::get('/', function (WelcomePagePresenter $presenter) {
    return view('welcome', $presenter->present());
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('/collection', function () {
    return view('collection');
})->middleware(['auth', 'verified'])->name('collection');

Route::get('/arena', function () {
    return view('arena');
})->middleware(['auth', 'verified'])->name('arena');

Route::get('/leaderboard', function () {
    return view('leaderboard');
})->middleware(['auth', 'verified'])->name('leaderboard');

Route::get('/workshop', function () {
    return view('workshop');
})->middleware(['auth', 'verified'])->name('workshop');

Route::get('/codex', function () {
    return view('codex');
})->middleware(['auth', 'verified'])->name('codex');

Route::get('/players/{user:name}', function (User $user) {
    return view('player-profile', ['user' => $user]);
})->middleware(['auth', 'verified'])->name('player.profile');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
