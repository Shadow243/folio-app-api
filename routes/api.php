<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Accounts\AccountController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Organisations\OrganisationController;
use App\Http\Controllers\Api\V1\Organisations\OrganisationMemberController;
use App\Http\Controllers\Api\V1\Loans\LoanController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\Transactions\TransactionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('v1.')->group(function (): void {

    // ─── Authentification ────────────────────────────────────────────────────
    Route::prefix('auth')->name('auth.')->group(function (): void {

        Route::post('register', RegisterController::class)->name('register');
        Route::post('login', [LoginController::class, 'login'])->name('login');
        Route::post('forgot-password', [LoginController::class, 'forgotPassword'])->name('forgot-password');
        Route::post('reset-password', [LoginController::class, 'resetPassword'])->name('reset-password');

        Route::post('two-factor/challenge', [LoginController::class, 'twoFactorChallenge'])
            ->middleware(['auth:sanctum', 'ability:two-factor-challenge'])
            ->name('two-factor.challenge');

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::get('me', [AuthController::class, 'me'])->name('me');
            Route::patch('profile', [AuthController::class, 'updateProfile'])->name('profile.update');
            Route::post('logout', [LoginController::class, 'logout'])->name('logout');

            Route::prefix('email')->name('email.')->group(function (): void {
                Route::post('verify', [AuthController::class, 'verifyEmail'])->name('verify');
                Route::post('resend', [AuthController::class, 'resendEmailOtp'])->name('resend');
            });

            Route::prefix('two-factor')->name('two-factor.')->group(function (): void {
                Route::post('enable', [AuthController::class, 'enableTwoFactor'])->name('enable');
                Route::post('confirm', [AuthController::class, 'confirmTwoFactor'])->name('confirm');
                Route::delete('/', [AuthController::class, 'disableTwoFactor'])->name('disable');
            });
        });
    });

    // ─── Routes protégées ────────────────────────────────────────────────────
    Route::middleware('auth:sanctum')->group(function (): void {

        // Notifications
        Route::prefix('notifications')->name('notifications.')->group(function (): void {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::post('read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
            Route::post('{id}/read', [NotificationController::class, 'markRead'])->name('read');
        });

        // Organisations
        Route::apiResource('organisations', OrganisationController::class);

        Route::prefix('organisations/{organisation}')->name('organisations.')->group(function (): void {
            Route::get('members', [OrganisationMemberController::class, 'index'])->name('members.index');
            Route::post('members', [OrganisationMemberController::class, 'store'])->name('members.store');
            Route::patch('members/{user}/role', [OrganisationMemberController::class, 'updateRole'])->name('members.role');
            Route::patch('members/{user}/permissions', [OrganisationMemberController::class, 'updatePermissions'])->name('members.permissions');
            Route::delete('members/{user}', [OrganisationMemberController::class, 'destroy'])->name('members.destroy');
            Route::delete('leave', [OrganisationMemberController::class, 'leave'])->name('members.leave');

            // Comptes d'une organisation
            Route::apiResource('accounts', AccountController::class)
                ->except(['index'])
                ->names([
                    'store'   => 'organisations.accounts.store',
                    'show'    => 'organisations.accounts.show',
                    'update'  => 'organisations.accounts.update',
                    'destroy' => 'organisations.accounts.destroy',
                ]);
            Route::get('accounts', [AccountController::class, 'index'])
                ->name('organisations.accounts.index');

            // Prêts
            Route::prefix('loans')->name('loans.')->group(function (): void {
                Route::get('/', [LoanController::class, 'index'])->name('index');
                Route::post('/', [LoanController::class, 'store'])->name('store');
                Route::get('{loan}', [LoanController::class, 'show'])->name('show');
                Route::post('{loan}/repay', [LoanController::class, 'repay'])->name('repay');
            });

            // Transactions
            Route::prefix('transactions')->name('transactions.')->group(function (): void {
                Route::get('/', [TransactionController::class, 'index'])->name('index');
                Route::post('/', [TransactionController::class, 'store'])->name('store');
                Route::get('pending', [TransactionController::class, 'pending'])->name('pending');
                Route::get('{transaction}', [TransactionController::class, 'show'])->name('show');
                Route::post('{transaction}/approve', [TransactionController::class, 'approve'])->name('approve');
                Route::post('{transaction}/reject', [TransactionController::class, 'reject'])->name('reject');
            });
        });
    });
});
