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
use App\Http\Controllers\Admin\EmailCampaignController;
use App\Http\Controllers\EmailCampaignUnsubscribeController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Admin\PaymentProviderController;
use App\Http\Controllers\Admin\RefundController;
use App\Http\Controllers\Admin\OrderManagementController;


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


Route::get('/checkout', [
    CheckoutController::class,
    'index',
])
    ->name('store.checkout.index');

Route::post('/checkout', [
    CheckoutController::class,
    'store',
])
    ->middleware('throttle:10,1')
    ->name('store.checkout.store');

Route::get('/checkout/complete/{orderNumber}', [
    CheckoutController::class,
    'complete',
])
    ->name('store.checkout.complete');


/*
|--------------------------------------------------------------------------
| Promotional Email Unsubscribe
|--------------------------------------------------------------------------
*/

Route::get(
    '/email-campaigns/unsubscribe/{recipient}',
    [EmailCampaignUnsubscribeController::class, 'show']
)
    ->middleware('signed')
    ->whereNumber('recipient')
    ->name('email-campaigns.unsubscribe');

Route::post(
    '/email-campaigns/unsubscribe/{recipient}',
    [EmailCampaignUnsubscribeController::class, 'unsubscribe']
)
    ->middleware('signed')
    ->whereNumber('recipient')
    ->name('email-campaigns.unsubscribe.submit');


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
| Email Campaign Management
|--------------------------------------------------------------------------
*/

        Route::resource('email-campaigns', EmailCampaignController::class)
            ->parameters(['email-campaigns' => 'emailCampaign'])
            ->except(['show'])
            ->middlewareFor('index', 'permission:email-campaigns.view')
            ->middlewareFor(['create', 'store'], 'permission:email-campaigns.create')
            ->middlewareFor(['edit', 'update'], 'permission:email-campaigns.edit')
            ->middlewareFor('destroy', 'permission:email-campaigns.delete');

        Route::get('email-campaigns/{emailCampaign}/recipients', [
            EmailCampaignController::class,
            'recipients',
        ])
            ->middleware('permission:email-campaigns.view')
            ->name('email-campaigns.recipients');

        Route::middleware('permission:email-campaigns.manage')->group(function () {

            Route::post('email-campaigns/{emailCampaign}/send-now', [
                EmailCampaignController::class,
                'sendNow',
            ])->name('email-campaigns.send-now');

            Route::post('email-campaigns/{emailCampaign}/cancel', [
                EmailCampaignController::class,
                'cancel',
            ])->name('email-campaigns.cancel');
        });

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

        /*
|--------------------------------------------------------------------------
| Customer Membership Management
|--------------------------------------------------------------------------
*/

        Route::get('customer-memberships', [
            CustomerMembershipController::class,
            'index',
        ])->name('customer-memberships.index')
            ->middleware('permission:memberships.view');

        Route::middleware('permission:memberships.create')->group(function () {
            Route::post('customer-memberships/{customer}/assign', [
                CustomerMembershipController::class,
                'assign',
            ])->name('customer-memberships.assign');
        });

        Route::middleware('permission:memberships.edit')->group(function () {
            Route::post('customer-memberships/{customer}/change-tier', [
                CustomerMembershipController::class,
                'changeTier',
            ])->name('customer-memberships.change-tier');

            Route::post('customer-memberships/{customer}/renew', [
                CustomerMembershipController::class,
                'renew',
            ])->name('customer-memberships.renew');

            Route::post('customer-memberships/{customer}/suspend', [
                CustomerMembershipController::class,
                'suspend',
            ])->name('customer-memberships.suspend');

            Route::post('customer-memberships/{customer}/reactivate', [
                CustomerMembershipController::class,
                'reactivate',
            ])->name('customer-memberships.reactivate');

            Route::post('customer-memberships/{customer}/cancel', [
                CustomerMembershipController::class,
                'cancel',
            ])->name('customer-memberships.cancel');
        });

        Route::get('customer-memberships/{customer}/history', [
            CustomerMembershipController::class,
            'history',
        ])->name('customer-memberships.history')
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


        /*
|--------------------------------------------------------------------------
| Payment Provider Management
|--------------------------------------------------------------------------
*/

        Route::get('payment-providers', [
            PaymentProviderController::class,
            'index',
        ])
            ->middleware('permission:payments.view')
            ->name('payment-providers.index');

        Route::get('payment-providers/{paymentProvider}/edit', [
            PaymentProviderController::class,
            'edit',
        ])
            ->middleware('permission:payments.edit')
            ->whereNumber('paymentProvider')
            ->name('payment-providers.edit');

        Route::put('payment-providers/{paymentProvider}', [
            PaymentProviderController::class,
            'update',
        ])
            ->middleware('permission:payments.edit')
            ->whereNumber('paymentProvider')
            ->name('payment-providers.update');

        Route::patch('payment-providers/{paymentProvider}/toggle-status', [
            PaymentProviderController::class,
            'toggleStatus',
        ])
            ->middleware('permission:payments.manage')
            ->whereNumber('paymentProvider')
            ->name('payment-providers.toggle-status');


        /*
|--------------------------------------------------------------------------
| Payment Management
|--------------------------------------------------------------------------
*/

        Route::get('payments', [
            \App\Http\Controllers\Admin\PaymentManagementController::class,
            'index',
        ])
            ->middleware('permission:payments.view')
            ->name('payments.index');

        Route::get('payments/{payment}', [
            \App\Http\Controllers\Admin\PaymentManagementController::class,
            'show',
        ])
            ->middleware('permission:payments.view')
            ->whereNumber('payment')
            ->name('payments.show');

        Route::post('payments/{payment}/approve', [
            \App\Http\Controllers\Admin\PaymentManagementController::class,
            'approve',
        ])
            ->middleware('permission:payments.manage')
            ->whereNumber('payment')
            ->name('payments.approve');

        Route::post('payments/{payment}/reject', [
            \App\Http\Controllers\Admin\PaymentManagementController::class,
            'reject',
        ])
            ->middleware('permission:payments.manage')
            ->whereNumber('payment')
            ->name('payments.reject');

        Route::post('payments/{payment}/confirm-cod', [
            \App\Http\Controllers\Admin\PaymentManagementController::class,
            'confirmCod',
        ])
            ->middleware('permission:payments.manage')
            ->whereNumber('payment')
            ->name('payments.confirm-cod');


        /*
|--------------------------------------------------------------------------
| Order Management
|--------------------------------------------------------------------------
*/

        Route::get('orders', [
            OrderManagementController::class,
            'index',
        ])
            ->middleware('permission:orders.view')
            ->name('orders.index');

        Route::get('orders/{order}', [
            OrderManagementController::class,
            'show',
        ])
            ->middleware('permission:orders.view')
            ->whereNumber('order')
            ->name('orders.show');

        Route::post('orders/{order}/confirm', [
            OrderManagementController::class,
            'confirm',
        ])
            ->middleware('permission:orders.manage')
            ->whereNumber('order')
            ->name('orders.confirm');

        Route::post('orders/{order}/process', [
            OrderManagementController::class,
            'startProcessing',
        ])
            ->middleware('permission:orders.manage')
            ->whereNumber('order')
            ->name('orders.process');

        Route::post('orders/{order}/complete', [
            OrderManagementController::class,
            'complete',
        ])
            ->middleware('permission:orders.manage')
            ->whereNumber('order')
            ->name('orders.complete');

        Route::post('orders/{order}/cancel', [
            OrderManagementController::class,
            'cancel',
        ])
            ->middleware('permission:orders.cancel')
            ->whereNumber('order')
            ->name('orders.cancel');

        Route::get('orders/{order}/invoice', [
            OrderManagementController::class,
            'invoice',
        ])
            ->middleware('permission:orders.view')
            ->whereNumber('order')
            ->name('orders.invoice');


        /*
|--------------------------------------------------------------------------
| Refund Management
|--------------------------------------------------------------------------
*/

        Route::get('refunds', [
            RefundController::class,
            'index',
        ])
            ->middleware('permission:payments.view')
            ->name('refunds.index');

        Route::get('refunds/{paymentRefund}', [
            RefundController::class,
            'show',
        ])
            ->middleware('permission:payments.view')
            ->whereNumber('paymentRefund')
            ->name('refunds.show');

        Route::post('refunds/{paymentRefund}/confirm', [
            RefundController::class,
            'confirm',
        ])
            ->middleware('permission:payments.refund')
            ->whereNumber('paymentRefund')
            ->name('refunds.confirm');

        Route::post('refunds/{paymentRefund}/reject', [
            RefundController::class,
            'reject',
        ])
            ->middleware('permission:payments.refund')
            ->whereNumber('paymentRefund')
            ->name('refunds.reject');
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

    Route::patch('/profile/marketing-email-preferences', [
        ProfileController::class,
        'updateMarketingEmailPreferences',
    ])->name('profile.marketing-email-preferences.update');

    Route::patch('/profile/membership-preferences', [
        ProfileController::class,
        'updateMembershipPreferences',
    ])->name('profile.membership-preferences.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

require __DIR__ . '/auth.php';
