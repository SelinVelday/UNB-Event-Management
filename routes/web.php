<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\CertificateVerifyController;
use App\Http\Controllers\CommitteeController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\MemberController;
use Illuminate\Support\Facades\Route;

// Publik
Route::get('/', [EventController::class, 'index'])->name('events.catalog');
Route::get('/events/{event}/ics', [EventController::class, 'downloadIcs'])->name('events.ics');
Route::get('/verify-certificate/{certificate_number?}', [CertificateVerifyController::class, 'verify'])->name('certificate.verify');

// Role 1: Administrator
Route::middleware(['auth', 'role:1'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminUserController::class, 'dashboard'])->name('dashboard');
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/users/{user}/toggle-active', [AdminUserController::class, 'toggleActive'])->name('users.toggle');
    Route::post('/users/{user}/revoke-role', [AdminUserController::class, 'revokeRole'])->name('users.revoke');
    Route::get('/transfer-owner', [AdminUserController::class, 'transferForm'])->name('transfer.form');
    Route::post('/transfer-owner', [AdminUserController::class, 'transferOwner'])->name('transfer.submit');
    Route::get('/audit-logs', [AdminUserController::class, 'auditLogs'])->name('audit-logs');
});

// Role 2: Tim Keuangan
Route::middleware(['auth', 'role:2'])->prefix('finance')->name('finance.')->group(function () {
    Route::get('/', [FinanceController::class, 'index'])->name('index');
    Route::post('/verify/{registrationId}', [FinanceController::class, 'verify'])->name('verify');
    Route::get('/export/csv', [FinanceController::class, 'exportCsv'])->name('export.csv');
    Route::get('/export/pdf', [FinanceController::class, 'exportPdf'])->name('export.pdf');
});

// Role 3: Panitia Event
Route::middleware(['auth', 'role:3'])->prefix('committee')->name('committee.')->group(function () {
    Route::get('/events', [CommitteeController::class, 'index'])->name('events.index');
    Route::get('/events/create', [CommitteeController::class, 'create'])->name('events.create');
    Route::post('/events', [CommitteeController::class, 'store'])->name('events.store');
    Route::get('/events/{event}/edit', [CommitteeController::class, 'edit'])->name('events.edit');
    Route::put('/events/{event}', [CommitteeController::class, 'update'])->name('events.update');
    Route::delete('/events/{event}', [CommitteeController::class, 'destroy'])->name('events.destroy');
    Route::get('/events/{event}/scanner', [CommitteeController::class, 'scanner'])->name('events.scanner');
    Route::post('/events/{event}/scanner', [CommitteeController::class, 'processScan'])->name('events.scan.process');
    Route::post('/events/{event}/certificates/generate', [CommitteeController::class, 'generateCertificates'])->name('events.certificates.generate');
    // Manajemen Multi-Sesi Event
    Route::get('/events/{event}/sessions', [CommitteeController::class, 'sessions'])->name('events.sessions.index');
    Route::post('/events/{event}/sessions', [CommitteeController::class, 'storeSession'])->name('events.sessions.store');
    Route::delete('/events/{event}/sessions/{session}', [CommitteeController::class, 'destroySession'])->name('events.sessions.destroy');
});

// Role 4: Member
Route::middleware(['auth', 'role:4'])->prefix('member')->name('member.')->group(function () {
    Route::get('/my-events', [MemberController::class, 'myEvents'])->name('my-events');
    Route::post('/events/{event}/register', [MemberController::class, 'register'])->name('register');
    Route::post('/registrations/{registration}/proof', [MemberController::class, 'uploadProof'])->name('upload-proof');
    Route::delete('/registrations/{registration}/cancel', [MemberController::class, 'cancel'])->name('cancel');
    Route::get('/history', [MemberController::class, 'history'])->name('history');
    Route::post('/registrations/{registration}/feedback', [MemberController::class, 'submitFeedback'])->name('feedback');
    Route::get('/registrations/{registration}/certificate', [MemberController::class, 'downloadCertificate'])->name('certificate.download');
});

require __DIR__ . '/auth.php';