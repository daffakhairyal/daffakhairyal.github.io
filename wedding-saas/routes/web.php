<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\InvitationManagerController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\PublicInvitationController;
use App\Http\Controllers\RsvpController;
use Illuminate\Support\Facades\Route;

// Public Commercial Landing Page & Live Multi-Theme Demo
Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/demo/{theme?}', [LandingController::class, 'demo'])->name('demo.show');

// Public Customer Wedding Invitation + Native RSVP Endpoint
Route::get('/u/{slug}', [PublicInvitationController::class, 'show'])->name('invitation.show');
Route::post('/u/{slug}/rsvp', [PublicInvitationController::class, 'storeRsvp'])->name('invitation.rsvp');

// Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Authenticated User Dashboard (EO, WO, MUA & Multi-Couple Support)
Route::middleware('auth')->prefix('dashboard')->name('dashboard.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('index');

    // Kelola Daftar Undangan Pasangan (Multi-Invitation)
    Route::get('/invitations', [InvitationManagerController::class, 'index'])->name('invitations');
    Route::post('/invitations', [InvitationManagerController::class, 'store'])->name('invitations.store');
    Route::post('/invitations/{invitation}/switch', [InvitationManagerController::class, 'switch'])->name('invitations.switch');
    Route::delete('/invitations/{invitation}', [InvitationManagerController::class, 'destroy'])->name('invitations.destroy');

    // Invitation Content Editor
    Route::get('/content', [DashboardController::class, 'editContent'])->name('content');
    Route::put('/content/general', [DashboardController::class, 'updateGeneral'])->name('content.general');
    Route::put('/content/couple', [DashboardController::class, 'updateCouple'])->name('content.couple');
    Route::put('/content/event', [DashboardController::class, 'updateEvent'])->name('content.event');
    Route::put('/content/video', [DashboardController::class, 'updateVideo'])->name('content.video');

    // Our Story Chapters CRUD
    Route::post('/stories', [DashboardController::class, 'storeStory'])->name('stories.store');
    Route::put('/stories/{story}', [DashboardController::class, 'updateStory'])->name('stories.update');
    Route::delete('/stories/{story}', [DashboardController::class, 'destroyStory'])->name('stories.destroy');

    // Prewed Gallery CRUD
    Route::post('/galleries', [DashboardController::class, 'storeGallery'])->name('galleries.store');
    Route::delete('/galleries/{gallery}', [DashboardController::class, 'destroyGallery'])->name('galleries.destroy');

    // Digital Gifts CRUD
    Route::post('/gifts', [DashboardController::class, 'storeGift'])->name('gifts.store');
    Route::delete('/gifts/{gift}', [DashboardController::class, 'destroyGift'])->name('gifts.destroy');

    // Guest List & WhatsApp Sender CRUD
    Route::get('/guests', [GuestController::class, 'index'])->name('guests');
    Route::post('/guests', [GuestController::class, 'store'])->name('guests.store');
    Route::put('/guests/{guest}', [GuestController::class, 'update'])->name('guests.update');
    Route::delete('/guests/{guest}', [GuestController::class, 'destroy'])->name('guests.destroy');
    Route::patch('/guests/{guest}/toggle-sent', [GuestController::class, 'toggleSent'])->name('guests.toggle-sent');
    Route::patch('/guests/{guest}/toggle-device-lock', [GuestController::class, 'toggleDeviceLock'])->name('guests.toggle-device-lock');
    Route::post('/guests/{guest}/reset-device', [GuestController::class, 'resetDevice'])->name('guests.reset-device');
    Route::post('/guests/toggle-privacy', [GuestController::class, 'togglePrivacy'])->name('guests.toggle-privacy');
    Route::put('/guests/wa-template', [GuestController::class, 'updateWaTemplate'])->name('guests.wa-template');
    Route::post('/guests/bulk-import', [GuestController::class, 'bulkImport'])->name('guests.bulk');
    Route::get('/guests/export-csv', [GuestController::class, 'exportCsv'])->name('guests.export');

    // RSVP & Guestbook Wishes
    Route::get('/rsvps', [RsvpController::class, 'index'])->name('rsvps');
    Route::delete('/rsvps/{rsvp}', [RsvpController::class, 'destroy'])->name('rsvps.destroy');
});
