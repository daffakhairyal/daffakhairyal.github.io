<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\AffiliateController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GardenOnlineController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\InvitationManagerController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\PublicInvitationController;
use App\Http\Controllers\RsvpController;
use Illuminate\Support\Facades\Route;

// Public Commercial Landing Page & Live Multi-Theme Demo
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/tema', [LandingController::class, 'themes'])->name('themes.index');
Route::get('/demo/{theme?}', [LandingController::class, 'demo'])->name('demo.show');
Route::get('/sitemap.xml', [LandingController::class, 'sitemap'])->name('sitemap');

// Public Customer Wedding Invitation + Native RSVP Endpoint
Route::get('/u/{slug}', [PublicInvitationController::class, 'show'])->name('invitation.show');
Route::post('/u/{slug}/rsvp', [PublicInvitationController::class, 'storeRsvp'])->name('invitation.rsvp');

// Harvest Moon Garden RPG — Online Guest Presence & Interactive Photobooth Sync
Route::prefix('/garden/{slug}')->name('garden.')->group(function () {
    Route::post('/sync', [GardenOnlineController::class, 'sync'])->middleware('throttle:120,1')->name('sync');
    Route::post('/leave', [GardenOnlineController::class, 'leave'])->name('leave');
    Route::post('/photobooth/session', [GardenOnlineController::class, 'upsertBoothSession'])->middleware('throttle:40,1')->name('booth.upsert');
    Route::get('/photobooth/session/{code}', [GardenOnlineController::class, 'showBoothSession'])->name('booth.show');
    Route::post('/photobooth/session/{code}/join', [GardenOnlineController::class, 'joinBoothSession'])->middleware('throttle:40,1')->name('booth.join');
    Route::post('/photobooth/invite/dismiss', [GardenOnlineController::class, 'dismissInvite'])->name('booth.dismiss');
});

// Official DOKU Checkout HTTP Notification Webhook (CSRF exempted in bootstrap/app.php)
Route::post('/webhooks/doku', [PaymentWebhookController::class, 'doku'])->name('webhooks.doku');
Route::get('/webhooks/doku', fn () => response()->json([
    'ok' => true,
    'service' => 'Qavya DOKU Webhook Endpoint',
    'message' => 'Endpoint aktif & siap menerima HTTP POST notification dari DOKU.',
]))->name('webhooks.doku.health');

// Authentication & Password Reset
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

    // Google OAuth 2.0 (Daftar & Masuk pakai Akun Google)
    Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Local DOKU Checkout Sandbox Simulator (used automatically when DOKU_CLIENT_ID is empty)
Route::middleware('auth')->group(function () {
    Route::get('/payment/doku-simulator/{invoiceNumber}', [BillingController::class, 'simulator'])->name('payment.doku.simulator');
    Route::post('/payment/doku-simulator/{invoiceNumber}', [BillingController::class, 'simulatorComplete'])->name('payment.doku.simulator.complete');
});

// Authenticated User Dashboard (EO, WO, MUA & Multi-Couple Support)
Route::middleware('auth')->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('index');

    // Kelola Daftar Undangan Pasangan (Multi-Invitation + Free 3 Quota -> Paid)
    Route::get('/invitations', [InvitationManagerController::class, 'index'])->name('invitations');
    Route::post('/invitations', [InvitationManagerController::class, 'store'])->name('invitations.store');
    Route::post('/invitations/{invitation}/switch', [InvitationManagerController::class, 'switch'])->name('invitations.switch');
    Route::delete('/invitations/{invitation}', [InvitationManagerController::class, 'destroy'])->name('invitations.destroy');

    // Billing & DOKU Checkout per Undangan (rate-limited untuk keamanan transaksi)
    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::get('/billing/checkout/{invitation}', [BillingController::class, 'checkout'])->name('billing.checkout');
    Route::post('/billing/preview', [BillingController::class, 'preview'])->middleware('throttle:30,1')->name('billing.preview');
    Route::post('/billing/checkout/{invitation}/pay', [BillingController::class, 'pay'])->middleware('throttle:12,1')->name('billing.pay');
    Route::get('/billing/invoice/{invoiceNumber}', [BillingController::class, 'show'])->name('billing.show');
    Route::post('/billing/invoice/{invoiceNumber}/sync', [BillingController::class, 'syncStatus'])->middleware('throttle:10,1')->name('billing.sync');

    // Affiliate & Referral Program (Komisi 10%)
    Route::get('/affiliate', [AffiliateController::class, 'index'])->name('affiliate');
    Route::put('/affiliate/payout', [AffiliateController::class, 'updatePayout'])->name('affiliate.payout');

    // Invitation Content Editor
    Route::get('/content', [DashboardController::class, 'editContent'])->name('content');
    Route::put('/content/general', [DashboardController::class, 'updateGeneral'])->name('content.general');
    Route::put('/content/spiritual', [DashboardController::class, 'updateSpiritual'])->name('content.spiritual');
    Route::put('/content/couple', [DashboardController::class, 'updateCouple'])->name('content.couple');
    Route::post('/content/couple-prewed', [DashboardController::class, 'storeCouplePrewed'])->name('content.couple-prewed.store');
    Route::delete('/content/couple-prewed/{index}', [DashboardController::class, 'destroyCouplePrewed'])->whereNumber('index')->name('content.couple-prewed.destroy');
    Route::put('/content/event', [DashboardController::class, 'updateEvent'])->name('content.event');
    Route::put('/content/dresscode', [DashboardController::class, 'updateDresscode'])->name('content.dresscode');
    Route::delete('/content/dresscode-photo/{index}', [DashboardController::class, 'destroyDresscodePhoto'])->name('content.dresscode.photo.destroy');
    Route::put('/content/closing', [DashboardController::class, 'updateClosing'])->name('content.closing');
    Route::post('/content/section-bg/{section}', [DashboardController::class, 'storeSectionBackground'])->name('content.section-bg.store');
    Route::delete('/content/section-bg/{section}/{index}', [DashboardController::class, 'destroySectionBackground'])->whereNumber('index')->name('content.section-bg.destroy');
    Route::delete('/content/section-bg/{section}', [DashboardController::class, 'clearSectionBackground'])->name('content.section-bg.clear');
    Route::delete('/content/photo/{field}', [DashboardController::class, 'destroyPhoto'])->name('content.photo.destroy');
    Route::put('/content/video', [DashboardController::class, 'updateVideo'])->name('content.video');

    // Our Story Chapters CRUD
    Route::post('/stories', [DashboardController::class, 'storeStory'])->name('stories.store');
    Route::put('/stories/{story}', [DashboardController::class, 'updateStory'])->name('stories.update');
    Route::delete('/stories/{story}/photo', [DashboardController::class, 'destroyStoryPhoto'])->name('stories.photo.destroy');
    Route::delete('/stories/{story}', [DashboardController::class, 'destroyStory'])->name('stories.destroy');

    // Prewed Gallery CRUD
    Route::post('/galleries', [DashboardController::class, 'storeGallery'])->name('galleries.store');
    Route::delete('/galleries/{gallery}', [DashboardController::class, 'destroyGallery'])->name('galleries.destroy');

    // Digital Gifts CRUD
    Route::post('/gifts', [DashboardController::class, 'storeGift'])->name('gifts.store');
    Route::delete('/gifts/{gift}', [DashboardController::class, 'destroyGift'])->name('gifts.destroy');

    // Guest List & WhatsApp Sender CRUD (static routes MUST be declared before {guest} wildcard)
    Route::get('/guests', [GuestController::class, 'index'])->name('guests');
    Route::post('/guests', [GuestController::class, 'store'])->name('guests.store');
    Route::post('/guests/toggle-privacy', [GuestController::class, 'togglePrivacy'])->name('guests.toggle-privacy');
    Route::put('/guests/wa-template', [GuestController::class, 'updateWaTemplate'])->name('guests.wa-template');
    Route::post('/guests/bulk-import', [GuestController::class, 'bulkImport'])->name('guests.bulk');
    Route::post('/guests/bulk-mark-sent', [GuestController::class, 'bulkMarkSent'])->name('guests.bulk-mark-sent');
    Route::post('/guests/bulk-send-api', [GuestController::class, 'bulkSendApi'])->middleware('throttle:10,1')->name('guests.bulk-send-api');
    Route::get('/guests/export-csv', [GuestController::class, 'exportCsv'])->name('guests.export');
    Route::put('/guests/{guest}', [GuestController::class, 'update'])->whereNumber('guest')->name('guests.update');
    Route::delete('/guests/{guest}', [GuestController::class, 'destroy'])->whereNumber('guest')->name('guests.destroy');
    Route::patch('/guests/{guest}/toggle-sent', [GuestController::class, 'toggleSent'])->whereNumber('guest')->name('guests.toggle-sent');
    Route::patch('/guests/{guest}/toggle-device-lock', [GuestController::class, 'toggleDeviceLock'])->whereNumber('guest')->name('guests.toggle-device-lock');
    Route::post('/guests/{guest}/reset-device', [GuestController::class, 'resetDevice'])->whereNumber('guest')->name('guests.reset-device');

    // RSVP & Guestbook Wishes
    Route::get('/rsvps', [RsvpController::class, 'index'])->name('rsvps');
    Route::delete('/rsvps/{rsvp}', [RsvpController::class, 'destroy'])->name('rsvps.destroy');
});

// Superadmin Panel (Kelola Paket, Harga, Diskon, Transaksi DOKU, Affiliate & Pengaturan)
Route::middleware(['auth', 'superadmin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::get('/users/{user}', [AdminController::class, 'showUser'])->name('users.show');
    Route::post('/users/{user}/toggle-admin', [AdminController::class, 'toggleUserAdmin'])->name('users.toggle-admin');

    Route::get('/packages', [AdminController::class, 'packages'])->name('packages');
    Route::post('/packages', [AdminController::class, 'storePackage'])->name('packages.store');
    Route::put('/packages/{package}', [AdminController::class, 'updatePackage'])->name('packages.update');
    Route::delete('/packages/{package}', [AdminController::class, 'destroyPackage'])->name('packages.destroy');

    Route::get('/bonus-promo', [AdminController::class, 'bonusPromo'])->name('bonus-promo');
    Route::put('/bonus-promo', [AdminController::class, 'updateBonusPromo'])->name('bonus-promo.update');
    Route::put('/bonus-promo/users/{user}', [AdminController::class, 'updateUserQuota'])->name('bonus-promo.user');

    Route::get('/discounts', [AdminController::class, 'discounts'])->name('discounts');
    Route::post('/discounts', [AdminController::class, 'storeDiscount'])->name('discounts.store');
    Route::put('/discounts/{discount}', [AdminController::class, 'updateDiscount'])->name('discounts.update');
    Route::delete('/discounts/{discount}', [AdminController::class, 'destroyDiscount'])->name('discounts.destroy');

    Route::get('/orders', [AdminController::class, 'orders'])->name('orders');
    Route::post('/orders/{order}/sync', [AdminController::class, 'syncOrderStatus'])->name('orders.sync');
    Route::post('/orders/{order}/mark-paid', [AdminController::class, 'markOrderPaid'])->name('orders.mark-paid');

    Route::get('/affiliates', [AdminController::class, 'affiliates'])->name('affiliates');
    Route::post('/affiliates/{commission}/pay-out', [AdminController::class, 'markCommissionPaidOut'])->name('affiliates.pay-out');

    Route::get('/settings', [AdminController::class, 'settings'])->name('settings');
    Route::put('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
});
