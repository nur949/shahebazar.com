<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\WholesaleController;
use App\Http\Controllers\EngageController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\ShopController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin panel
|--------------------------------------------------------------------------
*/
Route::prefix(config('app.admin_path'))->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'show'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->name('login.submit')->middleware('throttle:10,1');

    // Every route below needs admin access plus a permission for its section (see AdminMiddleware).
    Route::middleware(['auth', 'admin'])->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        // Orders and call center
        Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::post('orders/bulk-status', [Admin\OrderController::class, 'bulkStatus'])->name('orders.bulk-status');
        Route::post('orders/bulk-assign', [Admin\OrderController::class, 'bulkAssign'])->name('orders.bulk-assign');
        Route::post('orders/bulk-courier', [Admin\OrderController::class, 'bulkCourier'])->name('orders.bulk-courier')->middleware('throttle:10,1');
        Route::post('orders/bulk-block', [Admin\BlockController::class, 'bulkBlock'])->name('orders.bulk-block');
        Route::get('orders/fraud-check', [Admin\CourierController::class, 'fraudCheck'])->name('orders.fraud-check')->middleware('throttle:30,1');
        Route::get('courier/pathao-locations', [Admin\OrderController::class, 'pathaoLocations'])->name('courier.pathao-locations')->middleware('throttle:120,1');
        Route::post('orders/{order}/courier', [Admin\OrderController::class, 'sendCourier'])->name('orders.courier')->middleware('throttle:30,1');
        Route::post('orders/{order}/courier/refresh', [Admin\OrderController::class, 'refreshCourier'])->name('orders.courier.refresh')->middleware('throttle:30,1');
        Route::get('orders/{order}/comments', [Admin\OrderCommentController::class, 'index'])->name('orders.comments');
        Route::post('orders/{order}/comments', [Admin\OrderCommentController::class, 'store'])->name('orders.comments.store')->middleware('throttle:60,1');
        Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::get('orders/{order}/invoice', [Admin\OrderController::class, 'invoice'])->name('orders.invoice');
        Route::put('orders/{order}', [Admin\OrderController::class, 'update'])->name('orders.update');
        Route::delete('orders/{order}', [Admin\OrderController::class, 'destroy'])->name('orders.destroy');

        Route::get('call-center', [Admin\CallCenterController::class, 'index'])->name('call-center.index');
        Route::post('call-center/assign', [Admin\CallCenterController::class, 'assign'])->name('call-center.assign');
        Route::post('call-center/unassign', [Admin\CallCenterController::class, 'unassign'])->name('call-center.unassign');
        Route::post('call-center/orders/{order}/assign', [Admin\CallCenterController::class, 'assignSingle'])->name('call-center.assign-single');

        Route::get('incomplete-orders', [Admin\IncompleteOrderController::class, 'index'])->name('incomplete.index');
        Route::post('incomplete-orders/bulk-destroy', [Admin\IncompleteOrderController::class, 'bulkDestroy'])->name('incomplete.bulk-destroy');
        Route::post('incomplete-orders/bulk-make-order', [Admin\IncompleteOrderController::class, 'bulkMakeOrder'])->name('incomplete.bulk-make-order');
        Route::post('incomplete-orders/{incomplete}/make-order', [Admin\IncompleteOrderController::class, 'makeOrder'])->name('incomplete.make-order');
        Route::delete('incomplete-orders/{incomplete}', [Admin\IncompleteOrderController::class, 'destroy'])->name('incomplete.destroy');

        // Landing pages
        Route::get('landing-pages', [Admin\LandingPageController::class, 'index'])->name('landing.index');
        Route::get('landing-pages/create', [Admin\LandingPageController::class, 'create'])->name('landing.create');
        Route::post('landing-pages', [Admin\LandingPageController::class, 'store'])->name('landing.store');
        Route::get('landing-pages/{landing}/edit', [Admin\LandingPageController::class, 'edit'])->name('landing.edit');
        Route::put('landing-pages/{landing}', [Admin\LandingPageController::class, 'update'])->name('landing.update');
        Route::post('landing-pages/{landing}/toggle', [Admin\LandingPageController::class, 'toggle'])->name('landing.toggle');
        Route::delete('landing-pages/{landing}', [Admin\LandingPageController::class, 'destroy'])->name('landing.destroy');
        Route::post('editor/upload', [Admin\EditorController::class, 'upload'])->name('editor.upload')->middleware('throttle:60,1');

        // Customers by product, reports
        Route::get('product-customers', [Admin\ProductCustomerController::class, 'index'])->name('product-customers.index');
        Route::get('product-customers/export', [Admin\ProductCustomerController::class, 'export'])->name('product-customers.export');
        Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports');

        // Settings, IP and device blocking
        Route::get('settings/{group?}', [Admin\SettingController::class, 'edit'])->name('settings');
        Route::put('settings/{group}', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::get('ip-block', [Admin\BlockController::class, 'index'])->name('blocks.index');
        Route::post('ip-block', [Admin\BlockController::class, 'store'])->name('blocks.store');
        Route::delete('ip-block/{block}', [Admin\BlockController::class, 'destroy'])->name('blocks.destroy');

        Route::get('messages', [Admin\MessageController::class, 'index'])->name('messages.index');
        Route::get('messages/{message}', [Admin\MessageController::class, 'show'])->name('messages.show');
        Route::delete('messages/{message}', [Admin\MessageController::class, 'destroy'])->name('messages.destroy');

        // Mailboxes: reading and sending through IMAP/SMTP (see App\Support\MailboxClient)
        Route::prefix('mail')->name('mail.')->controller(Admin\MailController::class)->group(function () {
            $folders = array_keys(App\Support\MailboxClient::FOLDERS);

            Route::get('/', 'home')->name('home');
            Route::post('send', 'send')->middleware('throttle:20,1')->name('send');
            Route::get('accounts', 'accounts')->name('accounts');
            Route::post('accounts', 'storeAccount')->name('accounts.store');
            Route::put('accounts/{mailbox}', 'updateAccount')->name('accounts.update');
            Route::delete('accounts/{mailbox}', 'destroyAccount')->name('accounts.destroy');
            Route::get('{mailbox}/compose', 'compose')->whereNumber('mailbox')->name('compose');
            Route::delete('{mailbox}/trash/{uid}', 'destroy')->whereNumber(['mailbox', 'uid'])->name('destroy');
            Route::get('{mailbox}/{folder?}', 'folder')->whereNumber('mailbox')->whereIn('folder', $folders)->name('folder');
            Route::get('{mailbox}/{folder}/{uid}', 'show')->whereNumber(['mailbox', 'uid'])->whereIn('folder', $folders)->name('show');
            Route::post('{mailbox}/{folder}/{uid}/move', 'move')->whereNumber(['mailbox', 'uid'])->whereIn('folder', $folders)->name('move');
            Route::get('{mailbox}/{folder}/{uid}/attachment/{part}', 'attachment')->whereNumber(['mailbox', 'uid'])->whereIn('folder', $folders)->where('part', '[0-9]+(\.[0-9]+)*')->name('attachment');
        });

        Route::get('profile', [Admin\UserController::class, 'profile'])->name('profile');
        Route::put('profile', [Admin\UserController::class, 'updateProfile'])->name('profile.update');

        // Staff users, roles and permissions
        Route::resource('users', Admin\UserController::class)->except('show');
        Route::resource('roles', Admin\RoleController::class)->except('show');
        Route::get('permissions', [Admin\PermissionController::class, 'index'])->name('permissions.index');
        Route::post('permissions', [Admin\PermissionController::class, 'store'])->name('permissions.store');
        Route::put('permissions/{permission}', [Admin\PermissionController::class, 'update'])->name('permissions.update');
        Route::delete('permissions/{permission}', [Admin\PermissionController::class, 'destroy'])->name('permissions.destroy');

        Route::delete('product-images/{id}', [Admin\ResourceController::class, 'deleteImage'])->name('product-images.destroy');

        Route::get('r/{resource}', [Admin\ResourceController::class, 'index'])->name('resource.index');
        Route::get('r/{resource}/create', [Admin\ResourceController::class, 'create'])->name('resource.create');
        Route::post('r/{resource}', [Admin\ResourceController::class, 'store'])->name('resource.store');
        Route::get('r/{resource}/{id}/edit', [Admin\ResourceController::class, 'edit'])->name('resource.edit');
        Route::put('r/{resource}/{id}', [Admin\ResourceController::class, 'update'])->name('resource.update');
        Route::delete('r/{resource}/{id}', [Admin\ResourceController::class, 'destroy'])->name('resource.destroy');
        Route::post('r/{resource}/{id}/toggle', [Admin\ResourceController::class, 'toggle'])->name('resource.toggle');
    });
});

/*
|--------------------------------------------------------------------------
| Storefront
|--------------------------------------------------------------------------
*/
Route::get('/', [ShopController::class, 'home'])->name('home');
Route::get('shop', [ShopController::class, 'shop'])->name('shop');
Route::get('collections/{slug}', [ShopController::class, 'shop'])->name('collection');
Route::get('product/{slug}', [ShopController::class, 'product'])->name('product');
Route::get('product/{slug}/related', [ShopController::class, 'related'])->name('product.related')->middleware('throttle:120,1');
Route::get('product/{slug}/quick', [ShopController::class, 'quick'])->name('product.quick');
Route::post('product/{slug}/review', [EngageController::class, 'review'])->name('product.review')->middleware('throttle:5,10');
Route::post('product/{slug}/notify', [EngageController::class, 'notify'])->name('product.notify')->middleware('throttle:10,1');
Route::get('menu/{category:slug}', [ShopController::class, 'menuPanel'])->name('menu.panel')->middleware('throttle:240,1');
Route::get('home/section/{key}',[ShopController::class, 'homeSection'])->name('home.section')->where('key', '[a-z0-9\-]+')->middleware('throttle:240,1');
Route::get('products/row/{slug}', [ShopController::class, 'row'])->name('products.row')->middleware('throttle:120,1');
Route::get('products/by-ids', [ShopController::class, 'byIds'])->name('products.ids')->middleware('throttle:60,1');
Route::get('wishlist', [ShopController::class, 'wishlist'])->name('wishlist');
Route::get('search/suggest', [ShopController::class, 'suggest'])->name('search.suggest')->middleware('throttle:90,1');
Route::get('stores', [EngageController::class, 'stores'])->name('stores');
Route::get('return-request', [EngageController::class, 'returnForm'])->name('returns');
Route::post('return-request', [EngageController::class, 'submitReturn'])->name('returns.submit')->middleware('throttle:5,1');

Route::get('cart', [CartController::class, 'index'])->name('cart');
Route::get('cart/drawer', [CartController::class, 'drawer'])->name('cart.drawer');
Route::post('cart/add', [CartController::class, 'add'])->name('cart.add')->middleware('throttle:60,1');
Route::post('cart/update', [CartController::class, 'update'])->name('cart.update');
Route::post('cart/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::post('cart/coupon', [CartController::class, 'coupon'])->name('cart.coupon')->middleware('throttle:15,1');

Route::get('checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::post('checkout', [CheckoutController::class, 'place'])->name('checkout.place')->middleware(['block.guard', 'throttle:8,1']);
Route::post('checkout/capture', [CheckoutController::class, 'capture'])->name('checkout.capture')->middleware('throttle:40,1');

// Single product landing pages (built in admin > Landing Page)
Route::get('lp/{slug}', [LandingController::class, 'show'])->name('landing');
Route::post('lp/{slug}/order', [LandingController::class, 'order'])->name('landing.order')->middleware(['block.guard', 'throttle:8,1']);
Route::post('lp/{slug}/donate', [LandingController::class, 'donate'])->name('landing.donate')->middleware(['block.guard', 'throttle:8,1']);
Route::get('order/complete/{number}', [CheckoutController::class, 'complete'])->name('order.complete');
Route::get('track-order', [CheckoutController::class, 'track'])->name('track')->middleware('throttle:30,1');

Route::prefix('account')->name('account.')->group(function () {
    Route::middleware('guest:customer')->group(function () {
        Route::get('login', [AccountController::class, 'showLogin'])->name('login');
        Route::post('login', [AccountController::class, 'login'])->name('login.submit')->middleware('throttle:15,1');
        Route::get('register', [AccountController::class, 'showRegister'])->name('register');
        Route::post('register', [AccountController::class, 'register'])->name('register.submit')->middleware('throttle:6,1');
        Route::get('forgot-password', [AccountController::class, 'showForgot'])->name('forgot');
        Route::post('forgot-password', [AccountController::class, 'sendReset'])->name('forgot.submit')->middleware('throttle:5,1');
        Route::get('reset-password/{token}', [AccountController::class, 'showReset'])->name('reset');
        Route::post('reset-password', [AccountController::class, 'reset'])->name('reset.submit')->middleware('throttle:6,1');
    });
    Route::middleware('auth:customer')->group(function () {
        Route::post('logout', [AccountController::class, 'logout'])->name('logout');
        Route::get('orders/{number}', [AccountController::class, 'order'])->name('order');
        Route::put('profile', [AccountController::class, 'updateProfile'])->name('profile');
        Route::put('password', [AccountController::class, 'updatePassword'])->name('password');
    });
});
Route::get('account', [AccountController::class, 'dashboard'])->name('account')->middleware('auth:customer');

Route::get('contact', [PageController::class, 'contact'])->name('contact');
Route::post('contact', [PageController::class, 'submitContact'])->name('contact.submit')->middleware('throttle:6,1');
Route::get('wholesale', [WholesaleController::class, 'index'])->name('wholesale');
Route::post('wholesale/cart/add', [WholesaleController::class, 'addItem'])->name('wholesale.cart.add')->middleware('throttle:60,1');
Route::post('wholesale/cart/update', [WholesaleController::class, 'updateItem'])->name('wholesale.cart.update');
Route::post('wholesale/cart/remove', [WholesaleController::class, 'removeItem'])->name('wholesale.cart.remove');
Route::post('wholesale/order', [WholesaleController::class, 'placeOrder'])->name('wholesale.order')->middleware('throttle:10,1');
Route::post('wholesale', [PageController::class, 'submitWholesale'])->name('wholesale.submit')->middleware('throttle:6,1');
Route::post('newsletter', [PageController::class, 'subscribe'])->name('newsletter')->middleware('throttle:6,1');
Route::get('faq', [PageController::class, 'faq'])->name('faq');
Route::get('photo-credits', [PageController::class, 'credits'])->name('credits');
Route::get('sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');

// CMS pages (our story, quality, policies). Keep last.
Route::get('{slug}', [PageController::class, 'page'])->where('slug', '[a-z0-9\-]+')->name('page');
