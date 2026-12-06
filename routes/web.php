<?php

use App\Http\Controllers\CookbookController;
use App\Http\Controllers\RecipeController;
use App\Http\Controllers\RecipeCookController;
use App\Http\Controllers\RecipeImportController;
use App\Http\Controllers\ShoppingListController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    return $request->user()
        ? to_route('recipes.index')
        : to_route('login');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', fn () => to_route('recipes.index'))->name('dashboard');
    Route::resource('cookbooks', CookbookController::class)->except(['create', 'edit']);
    Route::post('recipes/import', [RecipeImportController::class, 'store'])->middleware('throttle:10,1')->name('recipes.import');
    Route::post('recipes/import/photo', [RecipeImportController::class, 'storePhoto'])->middleware('throttle:read-recipe')->name('recipes.import.photo');
    Route::post('recipes/import/text', [RecipeImportController::class, 'storeText'])->middleware('throttle:read-recipe')->name('recipes.import.text');
    Route::resource('recipes', RecipeController::class);
    Route::get('recipes/{recipe}/cook', [RecipeController::class, 'cook'])->name('recipes.cook');
    Route::post('recipes/{recipe}/cooks', [RecipeCookController::class, 'store'])->name('recipes.cooks.store');

    Route::controller(ShoppingListController::class)->prefix('shopping-list')->name('shopping-list.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('recipes/{recipe}', 'addRecipe')->name('recipes.store');
        Route::delete('recipes/{recipe}', 'removeRecipe')->name('recipes.destroy');
        Route::post('items', 'addItem')->name('items.store');
        Route::patch('items', 'check')->name('items.check');
        Route::patch('items/staples', 'keepStaples')->name('items.keep-staples');
        Route::delete('items/checked', 'clearChecked')->name('items.clear');
    });
});

require __DIR__.'/settings.php';
