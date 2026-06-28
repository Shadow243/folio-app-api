<?php

declare(strict_types=1);

namespace App\Actions\Organisation;

use App\Contracts\Services\OrganisationServiceInterface;
use App\Models\Organisation;
use App\Models\User;

class UpdateMemberPermissionsAction
{
    public function __construct(private readonly OrganisationServiceInterface $service) {}

    public function execute(
        Organisation $organisation,
        User $member,
        bool $canSubmitTransactions,
        int $transactionLimit,
    ): void {
        $this->service->updateMemberPermissions(
            $organisation, $member, $canSubmitTransactions, $transactionLimit
        );
    }
}
