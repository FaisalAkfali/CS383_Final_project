<?php

use App\Http\Controllers\Admin\CardController;
use App\Http\Controllers\Admin\DeckController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Api\GameApiController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\ProfileController;
use App\Models\Deck;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});
Route::post('/language', LanguageController::class)->name('language.update');

// Custom Dashboard Router
Route::get('/dashboard', function () {
    $user = Auth::user();
    if ($user->hasRole('admin')) {
        return redirect()->route('admin.dashboard');
    } elseif ($user->hasRole('player')) {
        return redirect()->route('player.dashboard');
    }

    abort(403, 'Your account does not have an assigned role.');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Role-Specific Routes
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'admin'])->name('dashboard');
    Route::resource('users', UserController::class)->except('show');
    Route::resource('decks', DeckController::class)->except('show');
    Route::resource('decks.cards', CardController::class)->except('show')->scoped();
});

Route::middleware(['auth', 'role:player'])->prefix('player')->name('player.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'player'])->name('dashboard');

});

Route::get('/player/play', function () {
    $deckId = Deck::where('is_active', true)->has('cards')->orderBy('id')->value('id');

    return view('player.play', compact('deckId'));
})->name('player.play');

// 1. Route to fetch cards for the game
Route::get('/play-data/{id}', function ($id) {
    return response()->json(Deck::where('is_active', true)->with('cards')->findOrFail($id)->cards);
})->name('play.data');

// 2. Route to save the game score
Route::post('/play-save', [GameApiController::class, 'saveSession'])
    ->middleware(['auth', 'role:admin|player'])
    ->name('play.save');

require __DIR__.'/auth.php';
