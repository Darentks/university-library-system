<?php

declare(strict_types=1);

namespace App\Application\Admin\User;

use App\Application\User\Account\EditAccount\AccountDetailsUpdater;
use App\Entity\User;

/** Administrative callers use the authorized UserAdministrationInterface. */
final readonly class UserAdministration
{
    public function __construct(private AccountDetailsUpdater $detailsUpdater)
    {
    }

    /** @return array<string, string> Form errors keyed by field name. */
    public function updateAccount(User $user, string $username, string $email): array
    {
        return $this->detailsUpdater->updateAccount($user, $username, $email);
    }
}
