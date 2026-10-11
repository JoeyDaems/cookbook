<?php

use App\Http\Controllers\CookbookController;
use App\Http\Controllers\RecipeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    return $request->user()
        ? to_route('recipes.index')
        : to_route('login');
})->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', fn () => to_route('recipes.index'))->name('dashboard');
    Route::resource('cookbooks', CookbookController::class);
    Route::resource('recipes', RecipeController::class);
});

require __DIR__.'/settings.php';
