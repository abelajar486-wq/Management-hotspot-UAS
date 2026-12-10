<?php

use App\Http\Controllers\ProfileController;
use App\Livewire\Admin\AccessControl;
use App\Livewire\Admin\ActiveSessions;
use App\Livewire\Admin\HotspotAccounts;
use App\Livewire\Admin\UserManagement;
use App\Livewire\Portal\CaptiveLogin;
use App\Livewire\Portal\HotspotStatus;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('home');

/*
|--------------------------------------------------------------------------
| Panel Administrator & Operator Nadi Bayang (Laravel Breeze + Spatie)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'role:administrator|operator|auditor'])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::get('/admin/sessions', ActiveSessions::class)
        ->middleware('permission:hotspot.view')
        ->name('admin.sessions');

    Route::get('/admin/accounts', HotspotAccounts::class)
        ->middleware('permission:hotspot.view')
        ->name('admin.accounts');
});

Route::middleware(['auth', 'verified', 'permission:hotspot.access.manage'])->group(function () {
    Route::get('/admin/access', AccessControl::class)->name('admin.access');

    Route::get('/admin/users', UserManagement::class)->name('admin.users');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/photo', [ProfileController::class, 'uploadPhoto'])->name('profile.photo');
    Route::delete('/profile/photo', [ProfileController::class, 'deletePhoto'])->name('profile.photo.delete');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Captive Portal Pengguna Hotspot (Terpisah dari Autentikasi Staf/Admin)
|--------------------------------------------------------------------------
*/
Route::prefix('portal')->name('portal.')->group(function () {
    Route::get('/', CaptiveLogin::class)->name('login');
    Route::get('/status', HotspotStatus::class)->name('status');
});

require __DIR__.'/auth.php';
