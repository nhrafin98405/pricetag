<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\HomepageSectionController;
use App\Http\Controllers\Admin\HomepageBannerController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductVariantController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])
    ->name('home');

Route::view('/cart.html', 'store.cart')->name('store.cart');
Route::view('/empty-cart.html', 'store.empty-cart')->name('store.empty-cart');

/*
|--------------------------------------------------------------------------
| Customer Dashboard
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', function () {
    return view('dashboard');
})
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

/*
|--------------------------------------------------------------------------
| Admin Routes
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('/dashboard', function () {
            return view('admin.dashboard');
        })->name('dashboard');

        Route::resource('homepage-sections', HomepageSectionController::class)
            ->except(['show']);

        Route::resource('homepage-banners', HomepageBannerController::class)
            ->except(['show']);

        Route::resource(
            'homepage-section-items',
            \App\Http\Controllers\Admin\HomepageSectionItemController::class
        )->except(['show']);

        Route::resource('categories', CategoryController::class)
            ->except(['show']);

        Route::resource('attributes', \App\Http\Controllers\Admin\AttributeController::class)
            ->except(['show']);

        Route::resource('products.variants', ProductVariantController::class)
            ->except(['show']);

        Route::resource('products', ProductController::class)
            ->except(['show']);
    });



/*
|--------------------------------------------------------------------------
| Super Admin Only - User Management
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'super-admin'])
    ->group(function () {
        Route::get('/users/create', [UserManagementController::class, 'create'])
            ->name('users.create');

        Route::post('/users', [UserManagementController::class, 'store'])
            ->name('users.store');
    });

/*
|--------------------------------------------------------------------------
| Authenticated User Profile
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

require __DIR__ . '/auth.php';
