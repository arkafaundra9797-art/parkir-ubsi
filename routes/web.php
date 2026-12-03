<?php

use App\Http\Controllers\AdminAnnouncementController;
use App\Http\Controllers\AdminAuditController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminGateController;
use App\Http\Controllers\AdminHoursController;
use App\Http\Controllers\AdminReportController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\AdminTariffController;
use App\Http\Controllers\AdminTransactionController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AdminZoneController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\CashController;
use App\Http\Controllers\DevPaymentController;
use App\Http\Controllers\EntryController;
use App\Http\Controllers\ExitController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentStatusController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QrisController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\StaffCashController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\StaffExitController;
use App\Http\Controllers\StaffPlateController;
use App\Http\Controllers\StaffShiftController;
use App\Http\Controllers\StaffVehicleController;
use App\Http\Controllers\TariffController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\WebhookController;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureStaff;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/beranda');

/*
|--------------------------------------------------------------------------
| Tamu (belum login)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);

    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
    Route::get('/forgot-password/sent', [ForgotPasswordController::class, 'sent'])->name('password.sent');
    Route::post('/forgot-password/resend', [ForgotPasswordController::class, 'resend'])->middleware('throttle:6,1')->name('password.resend');
});

/*
|--------------------------------------------------------------------------
| Tautan dari email (verifikasi dan reset sandi)
|--------------------------------------------------------------------------
*/
Route::get('/email/verify/{ulid}/{hash}', VerifyEmailController::class)
    ->middleware(['signed', 'throttle:6,1'])
    ->name('verification.verify');

Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])->name('password.reset');
Route::post('/reset-password', [ResetPasswordController::class, 'store'])->name('password.update');

/*
|--------------------------------------------------------------------------
| Webhook payment gateway (publik, dilindungi tanda tangan)
|--------------------------------------------------------------------------
*/
Route::post('/webhooks/payments/{gateway}', WebhookController::class)
    ->middleware('throttle:120,1')
    ->name('webhooks.payments');

/*
|--------------------------------------------------------------------------
| Sudah login (pengguna)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/beranda', [HomeController::class, 'index'])->name('beranda');
    Route::get('/map', [MapController::class, 'index'])->name('map');
    Route::get('/tariff', [TariffController::class, 'index'])->name('tariff');

    // Notifikasi (S19)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // Profil & Pengaturan (S16) dan Reset Kata Sandi (S18)
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/preferences', [ProfileController::class, 'preferences'])->middleware('throttle:60,1')->name('profile.preferences');
    Route::get('/profile/password', [PasswordController::class, 'edit'])->name('password.change');
    Route::put('/profile/password', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.change.update');
    Route::post('/profile/password/reset-link', [PasswordController::class, 'sendLink'])->middleware('throttle:3,1')->name('password.change.link');

    Route::get('/entry/scan', [EntryController::class, 'scan'])->name('entry.scan');
    Route::post('/entry/scan', [EntryController::class, 'store'])->middleware('throttle:12,1')->name('entry.store');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');

    Route::get('/billing', [BillingController::class, 'index'])->name('billing');
    Route::post('/sessions/{session}/invoice', [BillingController::class, 'invoice'])->name('sessions.invoice');

    Route::get('/pay/{invoice}', [PaymentController::class, 'show'])->name('pay.show');
    Route::post('/invoices/{invoice}/pay', [PaymentController::class, 'start'])->middleware('throttle:20,1')->name('pay.start');
    Route::get('/pay/{invoice}/qris', [QrisController::class, 'show'])->name('pay.qris');
    Route::get('/pay/{invoice}/cash', [CashController::class, 'show'])->name('pay.cash');

    Route::get('/payments/{payment}/status', [PaymentStatusController::class, 'status'])->middleware('throttle:60,1')->name('payments.status');
    Route::post('/payments/{payment}/check', [PaymentStatusController::class, 'check'])->middleware('throttle:20,1')->name('payments.check');

    // Keluar (S14/S15) dan struk
    Route::get('/exit/{session}', [ExitController::class, 'show'])->name('exit.show');
    Route::get('/exit/{session}/status', [ExitController::class, 'status'])->middleware('throttle:60,1')->name('exit.status');
    Route::post('/sessions/{session}/exit-token/renew', [ExitController::class, 'renew'])->middleware('throttle:10,1')->name('exit.renew');
    Route::get('/sessions/{session}/receipt.pdf', [ReceiptController::class, 'show'])->middleware('throttle:20,1')->name('receipt.pdf');

    // Simulator: hanya ada di lingkungan lokal
    if (app()->isLocal()) {
        Route::post('/dev/payments/{payment}/simulate', [DevPaymentController::class, 'simulate'])->name('dev.payments.simulate');
        Route::post('/dev/exit/{session}/scan', [ExitController::class, 'simulateScan'])->name('dev.exit.scan');
    }

    Route::prefix('profile/vehicles')->name('vehicles.')->group(function () {
        Route::get('/create', [VehicleController::class, 'create'])->name('create');
        Route::post('/', [VehicleController::class, 'store'])->name('store');
        Route::get('/{vehicle}/edit', [VehicleController::class, 'edit'])->name('edit');
        Route::put('/{vehicle}', [VehicleController::class, 'update'])->name('update');
        Route::post('/{vehicle}/primary', [ProfileController::class, 'primary'])->name('primary');
    });
});

/*
|--------------------------------------------------------------------------
| Panel Petugas (petugas dan admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', EnsureStaff::class])->prefix('staff')->name('staff.')->group(function () {
    Route::get('/', [StaffController::class, 'home'])->name('home');

    // Scan keluar
    Route::get('/exit', [StaffExitController::class, 'index'])->name('exit');
    Route::post('/exit/scan', [StaffExitController::class, 'scan'])->middleware('throttle:60,1')->name('exit.scan');

    // Konfirmasi tunai
    Route::get('/cash', [StaffCashController::class, 'index'])->middleware('throttle:60,1')->name('cash');
    Route::post('/cash/{payment}/confirm', [StaffCashController::class, 'confirm'])->middleware('throttle:30,1')->name('cash.confirm');

    // Verifikasi kendaraan
    Route::get('/vehicles', [StaffVehicleController::class, 'index'])->name('vehicles');
    Route::get('/stnk/vehicle/{vehicle}', [StaffVehicleController::class, 'stnkVehicle'])->name('stnk.vehicle');
    Route::get('/stnk/request/{changeRequest}', [StaffVehicleController::class, 'stnkRequest'])->name('stnk.request');
    Route::post('/vehicles/{vehicle}/review', [StaffVehicleController::class, 'review'])->middleware('throttle:60,1')->name('vehicles.review');
    Route::post('/vehicle-requests/{changeRequest}/review', [StaffVehicleController::class, 'reviewRequest'])->middleware('throttle:60,1')->name('vehicle-requests.review');

    // Cari plat, keluar manual, void
    Route::get('/plate', [StaffPlateController::class, 'index'])->middleware('throttle:60,1')->name('plate');
    Route::post('/sessions/{session}/manual-exit', [StaffPlateController::class, 'manualExit'])->middleware('throttle:20,1')->name('sessions.manual-exit');
    Route::post('/sessions/{session}/void', [StaffPlateController::class, 'void'])->middleware('throttle:20,1')->name('sessions.void');

    // Laporan shift
    Route::get('/shift', [StaffShiftController::class, 'index'])->name('shift');
});

/*
|--------------------------------------------------------------------------
| Panel Admin (khusus admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', EnsureAdmin::class])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'home'])->name('home');

    // Pengguna
    Route::get('/users', [AdminUserController::class, 'index'])->name('users');
    Route::post('/users', [AdminUserController::class, 'store'])->middleware('throttle:20,1')->name('users.store');
    Route::post('/users/{user}/approve', [AdminUserController::class, 'approve'])->name('users.approve');
    Route::post('/users/{user}/reject', [AdminUserController::class, 'reject'])->name('users.reject');
    Route::post('/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('users.suspend');
    Route::post('/users/{user}/activate', [AdminUserController::class, 'activate'])->name('users.activate');
    Route::post('/users/{user}/reset-2fa', [AdminUserController::class, 'resetTwoFactor'])->name('users.reset-2fa');

    // Tarif berversi
    Route::get('/tariffs', [AdminTariffController::class, 'index'])->name('tariffs');
    Route::post('/tariffs', [AdminTariffController::class, 'store'])->middleware('throttle:20,1')->name('tariffs.store');

    // Jam operasional dan kalender libur
    Route::get('/hours', [AdminHoursController::class, 'index'])->name('hours');
    Route::post('/hours', [AdminHoursController::class, 'update'])->name('hours.update');
    Route::post('/holidays', [AdminHoursController::class, 'storeHoliday'])->name('holidays.store');
    Route::post('/holidays/{holiday}/delete', [AdminHoursController::class, 'destroyHoliday'])->name('holidays.delete');

    // Pengumuman
    Route::get('/announcements', [AdminAnnouncementController::class, 'index'])->name('announcements');
    Route::post('/announcements', [AdminAnnouncementController::class, 'store'])->middleware('throttle:20,1')->name('announcements.store');
    Route::post('/announcements/{announcement}/end', [AdminAnnouncementController::class, 'end'])->name('announcements.end');
    Route::post('/announcements/{announcement}/delete', [AdminAnnouncementController::class, 'destroy'])->name('announcements.delete');

    // Zona dan baris
    Route::get('/zones', [AdminZoneController::class, 'index'])->name('zones');
    Route::post('/zones', [AdminZoneController::class, 'store'])->name('zones.store');
    Route::post('/zones/{zone}', [AdminZoneController::class, 'update'])->name('zones.update');
    Route::post('/zones/{zone}/rows', [AdminZoneController::class, 'storeRow'])->name('zones.rows.store');

    // Gerbang dan papan QR
    Route::get('/gates', [AdminGateController::class, 'index'])->name('gates');
    Route::post('/gates', [AdminGateController::class, 'store'])->name('gates.store');
    Route::post('/gates/{gate}', [AdminGateController::class, 'update'])->name('gates.update');
    Route::post('/gates/{gate}/rotate', [AdminGateController::class, 'rotate'])->middleware('throttle:10,1')->name('gates.rotate');
    Route::get('/gates/{gate}/board.pdf', [AdminGateController::class, 'board'])->middleware('throttle:20,1')->name('gates.board');

    // Transaksi dan rekonsiliasi
    Route::get('/transactions', [AdminTransactionController::class, 'index'])->name('transactions');
    Route::post('/transactions/{payment}/check', [AdminTransactionController::class, 'check'])->middleware('throttle:30,1')->name('transactions.check');
    Route::post('/transactions/{payment}/resolve', [AdminTransactionController::class, 'resolve'])->name('transactions.resolve');

    // Laporan dan ekspor
    Route::get('/reports', [AdminReportController::class, 'index'])->name('reports');
    Route::get('/reports/export', [AdminReportController::class, 'export'])->middleware('throttle:20,1')->name('reports.export');

    // Pengaturan sistem
    Route::get('/settings', [AdminSettingsController::class, 'index'])->name('settings');
    Route::post('/settings', [AdminSettingsController::class, 'update'])->name('settings.update');

    // Audit log (hanya baca)
    Route::get('/audit', [AdminAuditController::class, 'index'])->name('audit');
});