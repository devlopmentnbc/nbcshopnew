<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\AttributeController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\SubCategoryController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\FeaturedProductController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Middleware\AdminMiddleware;
use App\Models\Banner;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\CategoryListController;
use App\Http\Controllers\ProductDetailsController;
use App\Http\Controllers\ProductReviewController;

// Public Front-End Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::prefix('mobile/v1')->group(function () {
    Route::get('home', [HomeController::class, 'mobile']);
    Route::post('checkout', [CheckoutController::class, 'store'])->name('mobile.checkout')->block(30, 10);
    Route::get('orders/{orderNumber}', [CheckoutController::class, 'mobileStatus']);
});

Route::get('/shop', [ShopController::class, 'index'])->name('shop');
Route::get('/categories', [CategoryListController::class, 'index'])->name('categories');
Route::get('/search/live', [ShopController::class, 'liveSearch'])->name('search.live');


Route::get('/product-details/{slug?}', [ProductDetailsController::class, 'show'])
    ->name('product.details');

use App\Http\Controllers\CartController;

// Public Cart Routes (7-Day Session Cart)
Route::get('/cart/items', [CartController::class, 'getCart'])->name('cart.items');
Route::get('/cart/product/{product}', [CartController::class, 'productModalData'])->name('cart.product.modal');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/update', [CartController::class, 'update'])->name('cart.update');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/clear', [CartController::class, 'clear'])->name('cart.clear');

use App\Http\Controllers\Payments\CybersourceController;

// CyberSource Callback & Payment Routes
Route::get('/payments/cybersource/pay/{orderNumber}', [CybersourceController::class, 'pay'])->name('payments.cybersource.pay');
Route::post('/payments/cybersource/response', [CybersourceController::class, 'handleResponse'])->name('payments.cybersource.response');

// Checkout Routes (guest checkout allowed)
Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->name('checkout.store');
Route::post('/checkout/calculate-shipping', [CheckoutController::class, 'calculateShipping'])->name('checkout.calculate_shipping');
Route::get('/checkout/success/{orderNumber}', [CheckoutController::class, 'success'])->name('checkout.success');
Route::post('/checkout/upload-slip/{orderNumber}', [CheckoutController::class, 'customerUploadSlip'])->name('checkout.upload_slip');

// Customer Authentication Routes
Route::get('/login', [AuthController::class, 'showCustomerLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'customerLogin'])->name('login.submit');
Route::post('/register', [AuthController::class, 'customerRegister'])->name('register.submit');
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [AuthController::class, 'showProfile'])->name('profile');
    Route::post('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::post('/products/{product}/reviews', [ProductReviewController::class, 'store'])
        ->name('product.reviews.store');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Wishlist Routes
Route::get('/wishlist/items', [WishlistController::class, 'getItems'])->name('wishlist.items');
Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');

// Admin Authentication Routes
Route::get('/admin/login', [AdminAuthController::class, 'showAdminLoginForm'])->name('admin.login');
Route::post('/admin/login', [AdminAuthController::class, 'adminLogin'])->name('admin.login.submit');
Route::post('/admin/logout', [AdminAuthController::class, 'adminLogout'])->name('admin.logout');

use App\Http\Controllers\Admin\ShippingSettingController;
use App\Http\Controllers\Admin\HomeStorySettingController;
use App\Http\Controllers\Admin\HomeBrandsSettingController;
use App\Http\Controllers\Admin\TopBannerSettingController;
use App\Http\Controllers\Admin\ProductBenefitsSettingController;
use App\Http\Controllers\Admin\HomePopupSettingController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PickupController;
use App\Http\Controllers\Admin\ReportController;

use App\Http\Controllers\Api\CitypakWebhookController;

// Citypak Push Webhook Route
Route::post('/api/citypak/webhook', [CitypakWebhookController::class, 'handlePushWebhook'])->name('citypak.webhook');

// Protected Admin Routes
Route::middleware([AdminMiddleware::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index']);
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::post('brands/reorder', [BrandController::class, 'reorder'])->name('brands.reorder');
    Route::resource('brands', BrandController::class);
    Route::resource('banners', BannerController::class);
    Route::post('categories/reorder', [CategoryController::class, 'reorder'])->name('categories.reorder');
    Route::resource('categories', CategoryController::class);
    Route::post('sub-categories/reorder', [SubCategoryController::class, 'reorder'])->name('sub-categories.reorder');
    Route::resource('sub-categories', SubCategoryController::class);
    Route::resource('attributes', AttributeController::class);
    Route::resource('products', ProductController::class);
    Route::resource('promotions', PromotionController::class)->except('show');
    Route::resource('reviews', AdminReviewController::class)->except('show');
    Route::get('categories/{category}/sub-categories', [ProductController::class, 'getSubCategories'])->name('categories.sub-categories');
    Route::delete('product-images/{image}', [ProductController::class, 'destroyGalleryImage'])->name('products.gallery.destroy');
    Route::get('products/{product}/variants', [ProductController::class, 'manageVariants'])->name('products.variants.manage');
    Route::post('products/{product}/variants', [ProductController::class, 'updateVariants'])->name('products.variants.update');

    // Admin Reports & Analytics
    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');

    // Admin Orders
    Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/create', [OrderController::class, 'create'])->name('orders.create');
    Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');
    Route::patch('orders/{order}/payment-status', [OrderController::class, 'updatePaymentStatus'])->name('orders.updatePaymentStatus');
    Route::post('orders/{order}/upload-slip', [OrderController::class, 'uploadSlip'])->name('orders.uploadSlip');
    Route::delete('orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');

    // Citypak Courier Actions
    Route::post('orders/{order}/citypak/dispatch', [OrderController::class, 'dispatchCitypak'])->name('orders.citypak.dispatch');
    Route::get('orders/{order}/citypak/waybill', [OrderController::class, 'printWaybill'])->name('orders.citypak.waybill');
    Route::get('orders/{order}/citypak/track', [OrderController::class, 'trackCitypak'])->name('orders.citypak.track');
    Route::post('citypak/pickup', [OrderController::class, 'createPickup'])->name('citypak.pickup');

    // Courier Pickups Batch Management
    Route::get('pickups', [PickupController::class, 'index'])->name('pickups.index');
    Route::post('pickups', [PickupController::class, 'store'])->name('pickups.store');
    Route::get('pickups/{pickup}', [PickupController::class, 'show'])->name('pickups.show');

    // Shipping Settings (Sri Lanka domestic rate & free shipping threshold & Citypak)
    Route::get('settings/shipping', [ShippingSettingController::class, 'index'])->name('settings.shipping.index');
    Route::post('settings/shipping', [ShippingSettingController::class, 'update'])->name('settings.shipping.update');

    // Home page "Award-Winning, World-Class" story sections
    Route::get('settings/home-story', [HomeStorySettingController::class, 'index'])->name('settings.home-story.index');
    Route::post('settings/home-story/{section}', [HomeStorySettingController::class, 'update'])
        ->whereNumber('section')
        ->name('settings.home-story.update');

    // Home page "Our trusted Brands" section background image
    Route::get('settings/home-brands', [HomeBrandsSettingController::class, 'index'])->name('settings.home-brands.index');
    Route::post('settings/home-brands', [HomeBrandsSettingController::class, 'update'])->name('settings.home-brands.update');

    // Scrolling announcement banner at the top of every storefront page
    Route::get('settings/top-banner', [TopBannerSettingController::class, 'index'])->name('settings.top-banner.index');
    Route::post('settings/top-banner', [TopBannerSettingController::class, 'update'])->name('settings.top-banner.update');

    // Benefit badges under the price on the product details page
    Route::get('settings/product-benefits', [ProductBenefitsSettingController::class, 'index'])->name('settings.product-benefits.index');
    Route::post('settings/product-benefits', [ProductBenefitsSettingController::class, 'update'])->name('settings.product-benefits.update');

    // Promo popup shown when visitors open the home page
    Route::get('settings/home-popup', [HomePopupSettingController::class, 'index'])->name('settings.home-popup.index');
    Route::post('settings/home-popup', [HomePopupSettingController::class, 'update'])->name('settings.home-popup.update');

    // Featured Products (Best Sellers & New Arrivals)
    Route::get('featured/best-sellers', [FeaturedProductController::class, 'bestSellers'])->name('featured.best-sellers');
    Route::post('featured/best-sellers/add', [FeaturedProductController::class, 'addBestSeller'])->name('featured.best-sellers.add');
    Route::delete('featured/best-sellers/{product}', [FeaturedProductController::class, 'removeBestSeller'])->name('featured.best-sellers.remove');

    Route::get('featured/new-arrivals', [FeaturedProductController::class, 'newArrivals'])->name('featured.new-arrivals');
    Route::post('featured/new-arrivals/add', [FeaturedProductController::class, 'addNewArrival'])->name('featured.new-arrivals.add');
    Route::delete('featured/new-arrivals/{product}', [FeaturedProductController::class, 'removeNewArrival'])->name('featured.new-arrivals.remove');

    Route::get('featured/on-sale', [FeaturedProductController::class, 'onSale'])->name('featured.on-sale');
    Route::post('featured/on-sale/add', [FeaturedProductController::class, 'addOnSale'])->name('featured.on-sale.add');
    Route::delete('featured/on-sale/{product}', [FeaturedProductController::class, 'removeOnSale'])->name('featured.on-sale.remove');
});

/*
|--------------------------------------------------------------------------
| SEO: sitemap and clean catalog URLs
|--------------------------------------------------------------------------
| Keep these LAST. /{category} and /{category}/{subCategory} only receive
| URLs no route above matched; unknown slugs are a 404 (or a 301 for an old
| slug). Category slugs that clash with a route above are blocked in admin.
*/
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');
Route::get('/sitemap-pages.xml', [\App\Http\Controllers\SitemapController::class, 'pages'])->name('sitemap.pages');
Route::get('/sitemap-categories.xml', [\App\Http\Controllers\SitemapController::class, 'categories'])->name('sitemap.categories');
Route::get('/sitemap-products.xml', [\App\Http\Controllers\SitemapController::class, 'products'])->name('sitemap.products');
Route::get('/robots.txt', [\App\Http\Controllers\RobotsController::class, 'index'])->name('robots');
Route::get('/brands/{brand}', [ShopController::class, 'brand'])
    ->where('brand', '[A-Za-z0-9_-]+')
    ->name('brand.show');
Route::get('/{category}/{subCategory}', [ShopController::class, 'subCategory'])
    ->where(['category' => '[A-Za-z0-9_-]+', 'subCategory' => '[A-Za-z0-9_-]+'])
    ->name('sub-category.show');
Route::get('/{category}', [ShopController::class, 'category'])
    ->where('category', '[A-Za-z0-9_-]+')
    ->name('category.show');
