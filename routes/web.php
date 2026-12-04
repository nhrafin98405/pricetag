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
use App\Http\Controllers\Admin\CollectionController;
use App\Http\Controllers\Admin\WarehouseController;
use App\Http\Controllers\Admin\InventoryLocationController;
use App\Http\Controllers\Admin\InventoryStockController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Store\CartController;
use App\Http\Controllers\Admin\CouponController;
use App\Http\Controllers\Admin\MembershipTierController;
use App\Http\Controllers\Admin\CustomerMembershipController;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])
    ->name('home');

Route::resource('cart', CartController::class)
    ->only(['index', 'store', 'update', 'destroy'])
    ->names('store.cart');

/*
|--------------------------------------------------------------------------
| Customer Dashboard
|--------------------------------------------------------------------------
*/

Route::get('/dashboard', function () {
    return view('dashboard');
})
    ->middleware(['auth', 'verified', 'customer.active'])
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

        Route::post('/customers/{customer}/resend-invitation', [
            CustomerController::class,
            'resendInvitation',
        ])
            ->middleware('permission:customers.manage')
            ->whereNumber('customer')
            ->name('customers.resend-invitation');

        Route::resource('customers', CustomerController::class)
            ->middlewareFor(['index', 'show'], 'permission:customers.view')
            ->middlewareFor(['create', 'store'], 'permission:customers.create')
            ->middlewareFor(['edit', 'update'], 'permission:customers.edit')
            ->middlewareFor('destroy', 'permission:customers.manage');

        Route::post('/customers/{customer}/activate', [CustomerController::class, 'activate'])
            ->middleware('permission:customers.manage')
            ->whereNumber('customer')
            ->name('customers.activate');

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

        Route::resource('collections', CollectionController::class)
            ->except(['show']);

        Route::resource('coupons', CouponController::class)
            ->except(['show']);

        /*
|--------------------------------------------------------------------------
| Membership Tier Management
|--------------------------------------------------------------------------
*/

        Route::resource('membership-tiers', MembershipTierController::class)
            ->except(['show'])
            ->middlewareFor('index', 'permission:memberships.view')
            ->middlewareFor(['create', 'store'], 'permission:memberships.create')
            ->middlewareFor(['edit', 'update'], 'permission:memberships.edit')
            ->middlewareFor('destroy', 'permission:memberships.delete');

        Route::get('customer-memberships',[CustomerMembershipController::class, 'index'])
            ->name('customer-memberships.index')
            ->middleware('permission:memberships.view');

        Route::resource('attributes', \App\Http\Controllers\Admin\AttributeController::class)
            ->except(['show']);

        Route::resource('attributes.values', \App\Http\Controllers\Admin\AttributeValueController::class)
            ->except(['show']);

        Route::resource('products.variants', ProductVariantController::class)
            ->except(['show']);

        Route::resource('products', ProductController::class)
            ->except(['show']);

        Route::resource('warehouses', WarehouseController::class)
            ->except(['show']);

        Route::resource('inventory-locations', InventoryLocationController::class)
            ->except(['show']);

        Route::resource('inventory-stocks', InventoryStockController::class);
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

Route::middleware(['auth', 'customer.active'])->group(function () {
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
