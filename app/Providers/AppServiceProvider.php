<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\Repositories\AccountRepositoryInterface;
use App\Contracts\Repositories\ConversationRepositoryInterface;
use App\Contracts\Repositories\MessageRepositoryInterface;
use App\Contracts\Repositories\OrganisationRepositoryInterface;
use App\Contracts\Repositories\ParticipantRepositoryInterface;
use App\Contracts\Repositories\PollRepositoryInterface;
use App\Contracts\Repositories\TransactionRepositoryInterface;
use App\Contracts\Services\AccountServiceInterface;
use App\Contracts\Services\AuthServiceInterface;
use App\Contracts\Services\ConversationServiceInterface;
use App\Contracts\Services\MessageServiceInterface;
use App\Contracts\Services\OrganisationServiceInterface;
use App\Contracts\Services\ParticipantServiceInterface;
use App\Contracts\Services\PollServiceInterface;
use App\Contracts\Services\TransactionServiceInterface;
use App\Events\Auth\UserRegistered;
use App\Listeners\Auth\CreatePersonalOrganisation;
use App\Listeners\Auth\SendEmailVerificationOtp;
use App\Models\Account;
use App\Models\Organisation;
use App\Models\Transaction;
use App\Policies\AccountPolicy;
use App\Policies\OrganisationPolicy;
use App\Policies\TransactionPolicy;
use App\Repositories\AccountRepository;
use App\Repositories\ConversationRepository;
use App\Repositories\MessageRepository;
use App\Repositories\OrganisationRepository;
use App\Repositories\ParticipantRepository;
use App\Repositories\PollRepository;
use App\Repositories\TransactionRepository;
use App\Services\AccountService;
use App\Services\AuthService;
use App\Services\ConversationService;
use App\Services\MessageService;
use App\Services\OrganisationService;
use App\Services\ParticipantService;
use App\Services\PollService;
use App\Services\TransactionService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider;
use Illuminate\Support\Facades\Event;

class AppServiceProvider extends AuthServiceProvider
{
    /** @var array<class-string, class-string> */
    protected $policies = [
        Organisation::class => OrganisationPolicy::class,
        Account::class => AccountPolicy::class,
        Transaction::class => TransactionPolicy::class,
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

        $this->app->bind(ConversationRepositoryInterface::class, ConversationRepository::class);
        $this->app->bind(ConversationServiceInterface::class, ConversationService::class);
        $this->app->bind(MessageRepositoryInterface::class, MessageRepository::class);
        $this->app->bind(MessageServiceInterface::class, MessageService::class);
        $this->app->bind(ParticipantRepositoryInterface::class, ParticipantRepository::class);
        $this->app->bind(ParticipantServiceInterface::class, ParticipantService::class);
        $this->app->bind(PollRepositoryInterface::class, PollRepository::class);
        $this->app->bind(PollServiceInterface::class, PollService::class);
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
