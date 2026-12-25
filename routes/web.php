<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AddressSuggestionController;
use App\Http\Controllers\AttributeHintController;
use App\Http\Controllers\BatteryFilterController;
use App\Http\Controllers\BusinessPageController;
use App\Http\Controllers\CallbackRequestController;
use App\Http\Controllers\CarLandingController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CartPromoController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\GuideController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LegacyUrlController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PartsPageController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductQuestionController;
use App\Http\Controllers\QuickOrderController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\VkAuthController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\YandexAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/search', SearchController::class)->middleware('noindex')->name('search');
Route::get('/catalog/{product:slug}', [ProductController::class, 'show'])->name('product.show');
Route::get('/category/{category:slug}', [CategoryController::class, 'show'])->name('category.show');
Route::get('/category/{category:slug}/p/{seoCollection:slug}', [CategoryController::class, 'show'])->name('category.collection');
Route::get('/category/{category:slug}/p/{seoCollection:slug}/count', [CategoryController::class, 'count'])->name('category.collection.count');

// Сколько товаров будет с выбранным фильтром — для кнопки «Показать N товаров» на телефоне.
Route::get('/category/{category:slug}/count', [CategoryController::class, 'count'])->name('category.count');
// Страница «раздел + производитель» — индексируется; после /count, чтобы «count» не считался брендом.
Route::get('/category/{category:slug}/{manufacturer:slug}', [CategoryController::class, 'manufacturer'])->withoutScopedBindings()->name('category.manufacturer');
// Адрес как на старом сайте (OpenCart information/contact).
Route::get('/contact-us', ContactController::class)->name('contact');
Route::get('/dlya-organizatsiy', BusinessPageController::class)->name('business');
Route::get('/avtozapchasti', PartsPageController::class)->name('parts');
Route::get('/page/delivery', [PageController::class, 'redirectDelivery']);
Route::get('/page/{page:slug}', [PageController::class, 'show'])->name('page.show');
// «Как выбрать»: гайды, на которые ведут подсказки к характеристикам товара.
Route::get('/guide/{guide:slug}', [GuideController::class, 'show'])->name('guide.show');
Route::get('/hint/attribute/{attribute}', [AttributeHintController::class, 'attribute'])->middleware('noindex')->name('hint.attribute');
Route::get('/hint/case-type', [AttributeHintController::class, 'caseType'])->middleware('noindex')->name('hint.case-type');
Route::get('/hint/value/{attributeValue}', [AttributeHintController::class, 'value'])->middleware('noindex')->name('hint.value');

Route::get('/auth/yandex', [YandexAuthController::class, 'redirect'])->middleware(['guest', 'throttle:10,1', 'noindex'])->name('auth.yandex');
Route::get('/auth/yandex/callback', [YandexAuthController::class, 'callback'])->middleware(['throttle:10,1', 'noindex'])->name('auth.yandex.callback');
Route::post('/auth/yandex/link', [YandexAuthController::class, 'link'])->middleware(['auth', 'throttle:10,1', 'noindex'])->name('auth.yandex.link');
Route::post('/auth/yandex/merge', [YandexAuthController::class, 'merge'])->middleware(['auth', 'throttle:5,1', 'noindex'])->name('auth.yandex.merge');
Route::get('/auth/vkid', [VkAuthController::class, 'redirect'])->middleware(['guest', 'throttle:10,1', 'noindex'])->name('auth.vkid');
Route::get('/auth/vkid/callback', [VkAuthController::class, 'callback'])->middleware(['throttle:10,1', 'noindex'])->name('auth.vkid.callback');
Route::post('/auth/vkid/link', [VkAuthController::class, 'link'])->middleware(['auth', 'throttle:10,1', 'noindex'])->name('auth.vkid.link');
Route::post('/auth/vkid/merge', [VkAuthController::class, 'merge'])->middleware(['auth', 'throttle:5,1', 'noindex'])->name('auth.vkid.merge');

// Личный кабинет покупателя (вход, регистрация, восстановление пароля — Fortify).
// Адреса как на старом сайте.
Route::middleware(['auth', 'noindex'])->group(function () {
    Route::get('/my-account', [AccountController::class, 'index'])->name('account');
    Route::get('/order-history', [AccountController::class, 'orders'])->name('account.orders');
    Route::get('/order-history/{order}', [AccountController::class, 'order'])->whereNumber('order')->name('account.order');
});

Route::get('/cart', [CartController::class, 'index'])->middleware('noindex')->name('cart.index')->block();
Route::post('/cart/promo', [CartPromoController::class, 'store'])->name('cart.promo')->block();
Route::post('/cart/promo/remove', [CartPromoController::class, 'destroy'])->name('cart.promo.remove')->block();
Route::get('/cart/state', [CartController::class, 'state'])->middleware('noindex')->name('cart.state')->block();
Route::post('/cart/{product}', [CartController::class, 'store'])->name('cart.store')->block();
Route::patch('/cart/{product}', [CartController::class, 'update'])->name('cart.update')->block();
Route::delete('/cart/{product}', [CartController::class, 'destroy'])->name('cart.destroy')->block();

Route::get('/wishlist', [WishlistController::class, 'index'])->middleware('noindex')->name('wishlist.index');
Route::post('/wishlist/{product}', [WishlistController::class, 'store'])->name('wishlist.store');
Route::delete('/wishlist/{product}', [WishlistController::class, 'destroy'])->name('wishlist.destroy');

// Адрес как на старом сайте (product/compare).
Route::get('/compare-products', [CompareController::class, 'index'])->middleware('noindex')->name('compare.index');
Route::post('/compare-products/{product}', [CompareController::class, 'store'])->name('compare.store');
Route::delete('/compare-products/{product}', [CompareController::class, 'destroy'])->name('compare.destroy');

Route::get('/checkout', [CheckoutController::class, 'create'])->middleware('noindex')->name('checkout.create');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store')->block();
Route::get('/checkout/address-suggestions', AddressSuggestionController::class)->middleware(['noindex', 'throttle:60,1'])->name('checkout.address-suggestions');
Route::get('/checkout/success', [CheckoutController::class, 'success'])->middleware('noindex')->name('checkout.success');

Route::get('/callback', [CallbackRequestController::class, 'create'])->middleware('noindex')->name('callback.create');
Route::post('/callback', [CallbackRequestController::class, 'store'])->middleware('throttle:5,1')->name('callback.store');

Route::get('/quick-order/{product}', [QuickOrderController::class, 'create'])->middleware('noindex')->name('quick-order.create');
Route::post('/quick-order/{product}', [QuickOrderController::class, 'store'])->middleware('throttle:10,1')->name('quick-order.store');

Route::get('/product-question/{product}', [ProductQuestionController::class, 'create'])->middleware('noindex')->name('product-question.create');
Route::post('/product-question/{product}', [ProductQuestionController::class, 'store'])->middleware('throttle:5,1')->name('product-question.store');

Route::get('/podbor-akb', [BatteryFilterController::class, 'show'])->name('battery-selection');

// Посадочные «Аккумулятор для <модель>» — все марки кроме спецтехники (shop.car_landings).
Route::get('/akkumulyator-dlya', [CarLandingController::class, 'index'])->name('car-landing.index');
Route::get('/akkumulyator-dlya/{brand}', [CarLandingController::class, 'brand'])->name('car-landing.brand');
Route::get('/akkumulyator-dlya/{brand}/{model}', [CarLandingController::class, 'model'])->name('car-landing.model');
Route::get('/akkumulyator-dlya/{brand}/{model}/{generation}', [CarLandingController::class, 'generation'])->name('car-landing.generation');

Route::prefix('battery-filter')->name('battery-filter.')->group(function () {
    Route::get('/models', [BatteryFilterController::class, 'getModels'])->name('models');
    Route::get('/generations', [BatteryFilterController::class, 'getGenerations'])->name('generations');
    Route::get('/engines', [BatteryFilterController::class, 'getEngines'])->name('engines');
    Route::get('/result', [BatteryFilterController::class, 'getResult'])->name('result');
});

// Адреса старого сайта (OpenCart) — 301 на новые; всё остальное — 404.
Route::fallback(LegacyUrlController::class);
