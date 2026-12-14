<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AdminAuthController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\CafePosController;
use App\Http\Controllers\ModuleController;
use App\Http\Controllers\OpenPlayController;
use App\Http\Controllers\WebsiteController;
use Illuminate\Support\Facades\Route;

Route::middleware(['throttle:global', 'throttle:public-read'])->group(function () {
    Route::get('/', [WebsiteController::class, 'home'])->name('website.home');
    Route::get('/about', [WebsiteController::class, 'page'])->defaults('page', 'about')->name('website.about');
    Route::get('/courts', [WebsiteController::class, 'page'])->defaults('page', 'courts')->name('website.courts');
    Route::get('/membership', [WebsiteController::class, 'page'])->defaults('page', 'membership')->name('website.membership');
    Route::get('/cafe', [WebsiteController::class, 'page'])->defaults('page', 'cafe')->name('website.cafe');
    Route::get('/book-a-court', [WebsiteController::class, 'booking'])->name('website.book');
});
Route::post('/book-a-court', [WebsiteController::class, 'storeBooking'])->middleware(['throttle:global', 'throttle:public-booking'])->name('website.book.store');

Route::post('/admin/login', [AdminAuthController::class, 'login'])->middleware(['throttle:global', 'throttle:admin-login'])->name('admin.login');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

Route::get('/open-play/{session}/live', [OpenPlayController::class, 'live'])->middleware(['throttle:global', 'throttle:public-read'])->name('open-play.live');
Route::get('/open-play/{session}/check-in', [OpenPlayController::class, 'checkinPage'])->middleware(['throttle:global', 'throttle:public-read'])->name('open-play.checkin');
Route::post('/open-play/{session}/check-in', [OpenPlayController::class, 'checkin'])->middleware(['throttle:global', 'throttle:open-play-checkin'])->name('open-play.checkin.store');
Route::post('/open-play/{session}/check-in/{token}', [OpenPlayController::class, 'checkinToken'])->middleware(['throttle:global', 'throttle:open-play-checkin'])->name('open-play.checkin.token');

// Apply the coarse IP limiter before the database-backed admin session lookup
// so unauthenticated floods cannot force an auth query for every request.
Route::middleware(['throttle:global', 'admin.auth', 'throttle:admin'])->group(function () {
    Route::get('/admin/password', [AdminAuthController::class, 'editPassword'])->name('admin.password.edit');
    Route::put('/admin/password', [AdminAuthController::class, 'updatePassword'])->name('admin.password.update');
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('admin.permission:dashboard.view')->name('dashboard');

    Route::middleware('admin.permission:users.manage')->prefix('manage/users')->name('admin.users.')->controller(AdminUserController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{user}/edit', 'edit')->name('edit');
        Route::put('/{user}', 'update')->name('update');
    });

    Route::middleware('admin.permission:cafe.manage')->group(function () {
        Route::get('/manage/cafe', [CafePosController::class, 'index'])->name('cafe.pos');
        Route::post('/manage/cafe/checkout', [CafePosController::class, 'checkout'])->name('cafe.checkout');
        Route::post('/manage/cafe/member-scan', [CafePosController::class, 'scanMember'])->name('cafe.member-scan');
        Route::patch('/manage/cafe/paddle-rentals/{rental}/return', [CafePosController::class, 'returnPaddle'])->name('cafe.paddle-rentals.return');
    });

    Route::middleware('admin.permission:open_play.manage')->prefix('manage/open-play')->name('open-play.')->controller(OpenPlayController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'storeSession')->name('store');
        Route::get('/{session}', 'show')->name('show');
        Route::post('/{session}/players', 'addPlayer')->name('players.store');
        Route::post('/{session}/roster', 'importRoster')->name('roster.import');
        Route::post('/{session}/settings', 'updateSettings')->name('settings.update');
        Route::post('/{session}/courts', 'addCourt')->name('courts.store');
        Route::get('/{session}/dupr.csv', 'exportDupr')->name('dupr.export');
        Route::delete('/{session}/players/{player}', 'removePlayer')->name('players.destroy');
        Route::post('/{session}/matches', 'createMatch')->name('matches.store');
        Route::post('/{session}/matches/{match}/finish', 'finishMatch')->name('matches.finish');
        Route::post('/{session}/matches/{match}/swap-winner', 'swapWinner')->name('matches.swap-winner');
    });

    Route::delete('/manage/courts/{court}/media/{media}', [ModuleController::class, 'destroyCourtMedia'])->middleware('admin.permission:courts.manage')->name('courts.media.destroy');
    Route::middleware('admin.permission:bookings.manage')->group(function () {
        Route::get('/manage/bookings/{booking}/details', [ModuleController::class, 'bookingDetails'])->name('bookings.show');
        Route::patch('/manage/bookings/{booking}/status', [ModuleController::class, 'updateBookingStatus'])->name('bookings.status.update');
        Route::get('/manage/bookings/{booking}/payment-proof', [ModuleController::class, 'bookingPaymentProof'])->name('bookings.payment-proof');
    });

    Route::prefix('manage/{module}')->name('modules.')->controller(ModuleController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{record}/edit', 'edit')->name('edit');
        Route::put('/{record}', 'update')->name('update');
        Route::delete('/{record}', 'destroy')->name('destroy');
    });
});
