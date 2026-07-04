<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Accounts\AccountController;
use App\Http\Controllers\Api\V1\AppSettingsController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\Budgets\BudgetController;
use App\Http\Controllers\Api\V1\Chat\ConversationController;
use App\Http\Controllers\Api\V1\Chat\MessageController;
use App\Http\Controllers\Api\V1\Chat\ParticipantController;
use App\Http\Controllers\Api\V1\Chat\PollController;
use App\Http\Controllers\Api\V1\Contributions\ContributionController;
use App\Http\Controllers\Api\V1\Loans\LoanController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\OcrController;
use App\Http\Controllers\Api\V1\Organisations\OrganisationController;
use App\Http\Controllers\Api\V1\Organisations\OrganisationMemberController;
use App\Http\Controllers\Api\V1\Projects\ProjectController;
use App\Http\Controllers\Api\V1\PushTokenController;
use App\Http\Controllers\Api\V1\Tasks\TaskController;
use App\Http\Controllers\Api\V1\Transactions\TransactionController;
use App\Http\Controllers\Api\V1\UserSearchController;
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

        // Recherche d'utilisateurs + invitations
        Route::get('users/search', [UserSearchController::class, 'search'])->name('users.search');
        Route::get('my-invitations', [UserSearchController::class, 'myInvitations'])->name('invitations.index');

        // Mes cotisations (toutes organisations)
        Route::get('my-contributions', [ContributionController::class, 'myGroups'])->name('contributions.mine');
        Route::post('contribution-members/{member}/accept', [ContributionController::class, 'acceptInvitation'])->name('contributions.accept');

        // Push Notifications token
        Route::post('push-token', [PushTokenController::class, 'store'])->name('push-token.store');
        Route::delete('push-token', [PushTokenController::class, 'destroy'])->name('push-token.destroy');

        // App Settings (catégories, devises…)
        Route::get('settings', [AppSettingsController::class, 'index'])->name('settings.index');
        Route::put('settings/{key}', [AppSettingsController::class, 'update'])->name('settings.update');

        // OCR
        Route::post('ocr/receipt', [OcrController::class, 'analyzeReceipt'])->name('ocr.receipt');

        // Notifications
        Route::prefix('notifications')->name('notifications.')->group(function (): void {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::post('read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
            Route::post('{id}/read', [NotificationController::class, 'markRead'])->name('read');
        });

        // Chat : conversations, messages, invitations, sondages (indépendant des organisations)
        Route::get('conversation-invitations', [ParticipantController::class, 'myInvitations'])->name('conversation-invitations.index');
        Route::post('conversation-participants/{participant}/accept', [ParticipantController::class, 'accept'])->name('conversation-participants.accept');
        Route::post('conversation-participants/{participant}/decline', [ParticipantController::class, 'decline'])->name('conversation-participants.decline');

        Route::prefix('conversations')->name('conversations.')->group(function (): void {
            Route::get('/', [ConversationController::class, 'index'])->name('index');
            Route::post('/', [ConversationController::class, 'store'])->name('store');
            Route::get('{conversation}', [ConversationController::class, 'show'])->name('show');
            Route::patch('{conversation}', [ConversationController::class, 'update'])->name('update');
            Route::delete('{conversation}', [ConversationController::class, 'destroy'])->name('destroy');
            Route::post('{conversation}/read', [ConversationController::class, 'markRead'])->name('read');
            Route::delete('{conversation}/leave', [ParticipantController::class, 'leave'])->name('leave');

            Route::get('{conversation}/participants', [ParticipantController::class, 'index'])->name('participants.index');
            Route::post('{conversation}/participants', [ParticipantController::class, 'store'])->name('participants.store');
            Route::delete('{conversation}/participants/{user}', [ParticipantController::class, 'destroy'])->name('participants.destroy');

            Route::get('{conversation}/messages', [MessageController::class, 'index'])->name('messages.index');
            Route::post('{conversation}/messages', [MessageController::class, 'store'])->name('messages.store');
            Route::patch('{conversation}/messages/{message}', [MessageController::class, 'update'])->name('messages.update');
            Route::delete('{conversation}/messages/{message}', [MessageController::class, 'destroy'])->name('messages.destroy');
            Route::delete('{conversation}/messages/{message}/mine', [MessageController::class, 'destroyForMe'])->name('messages.destroy-for-me');
            Route::post('{conversation}/messages/{message}/react', [MessageController::class, 'react'])->name('messages.react');
            Route::delete('{conversation}/messages/{message}/react', [MessageController::class, 'unreact'])->name('messages.unreact');

            Route::post('{conversation}/messages/{message}/poll/vote', [PollController::class, 'vote'])->name('messages.poll.vote');
            Route::delete('{conversation}/messages/{message}/poll/vote', [PollController::class, 'retractVote'])->name('messages.poll.retract-vote');
            Route::post('{conversation}/messages/{message}/poll/close', [PollController::class, 'close'])->name('messages.poll.close');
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
                    'store' => 'organisations.accounts.store',
                    'show' => 'organisations.accounts.show',
                    'update' => 'organisations.accounts.update',
                    'destroy' => 'organisations.accounts.destroy',
                ]);
            Route::get('accounts', [AccountController::class, 'index'])
                ->name('organisations.accounts.index');

            // Tâches
            Route::prefix('tasks')->name('tasks.')->group(function (): void {
                Route::get('/', [TaskController::class, 'index'])->name('index');
                Route::post('/', [TaskController::class, 'store'])->name('store');
                Route::patch('{task}', [TaskController::class, 'update'])->name('update');
                Route::post('{task}/toggle', [TaskController::class, 'toggle'])->name('toggle');
                Route::delete('{task}', [TaskController::class, 'destroy'])->name('destroy');
            });

            // Projets
            Route::prefix('projects')->name('projects.')->group(function (): void {
                Route::get('/', [ProjectController::class, 'index'])->name('index');
                Route::post('/', [ProjectController::class, 'store'])->name('store');
                Route::patch('{project}', [ProjectController::class, 'update'])->name('update');
                Route::post('{project}/complete', [ProjectController::class, 'complete'])->name('complete');
                Route::delete('{project}', [ProjectController::class, 'destroy'])->name('destroy');
            });

            // Cotisations & Tontines
            Route::prefix('contributions')->name('contributions.')->group(function (): void {
                Route::get('/', [ContributionController::class, 'index'])->name('index');
                Route::post('/', [ContributionController::class, 'store'])->name('store');
                Route::get('{contribution}', [ContributionController::class, 'show'])->name('show');
                Route::delete('{contribution}', [ContributionController::class, 'destroy'])->name('destroy');
                Route::post('{contribution}/members', [ContributionController::class, 'addMember'])->name('members.store');
                Route::post('{contribution}/pay', [ContributionController::class, 'recordPayment'])->name('pay');
                Route::post('{contribution}/members/{member}/received', [ContributionController::class, 'markTontineReceived'])->name('members.received');
                Route::post('{contribution}/leave', [ContributionController::class, 'leave'])->name('leave');
            });

            // Budgets
            Route::apiResource('budgets', BudgetController::class)
                ->names([
                    'index' => 'organisations.budgets.index',
                    'store' => 'organisations.budgets.store',
                    'show' => 'organisations.budgets.show',
                    'update' => 'organisations.budgets.update',
                    'destroy' => 'organisations.budgets.destroy',
                ]);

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
