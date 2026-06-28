<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Repositories\AccountRepositoryInterface;
use App\Contracts\Repositories\OrganisationRepositoryInterface;
use App\Contracts\Services\AccountServiceInterface;
use App\Contracts\Services\AuthServiceInterface;
use App\Contracts\Services\OrganisationServiceInterface;
use App\Events\Auth\UserRegistered;
use App\Listeners\Auth\CreatePersonalOrganisation;
use App\Listeners\Auth\SendEmailVerificationOtp;
use App\Contracts\Repositories\TransactionRepositoryInterface;
use App\Contracts\Services\TransactionServiceInterface;
use App\Models\Account;
use App\Models\Organisation;
use App\Models\Transaction;
use App\Policies\AccountPolicy;
use App\Policies\OrganisationPolicy;
use App\Policies\TransactionPolicy;
use App\Repositories\TransactionRepository;
use App\Services\TransactionService;
use App\Repositories\AccountRepository;
use App\Repositories\OrganisationRepository;
use App\Services\AccountService;
use App\Services\AuthService;
use App\Services\OrganisationService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider;
use Illuminate\Support\Facades\Event;

class AppServiceProvider extends AuthServiceProvider
{
    /** @var array<class-string, class-string> */
    protected $policies = [
        Organisation::class => OrganisationPolicy::class,
        Account::class      => AccountPolicy::class,
        Transaction::class  => TransactionPolicy::class,
    ];

    public function register(): void
    {
        $this->app->bind(AuthServiceInterface::class, AuthService::class);
        $this->app->bind(OrganisationRepositoryInterface::class, OrganisationRepository::class);
        $this->app->bind(OrganisationServiceInterface::class, OrganisationService::class);
        $this->app->bind(AccountRepositoryInterface::class, AccountRepository::class);
        $this->app->bind(AccountServiceInterface::class, AccountService::class);
        $this->app->bind(TransactionRepositoryInterface::class, TransactionRepository::class);
        $this->app->bind(TransactionServiceInterface::class, TransactionService::class);
    }

    public function boot(): void
    {
        $this->registerPolicies();

        Model::preventLazyLoading(! app()->isProduction());

        // Après inscription : envoyer OTP email + créer organisation personnelle
        Event::listen(UserRegistered::class, [
            SendEmailVerificationOtp::class,
            CreatePersonalOrganisation::class,
        ]);
    }
}
