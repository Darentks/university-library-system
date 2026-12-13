<?php

declare(strict_types=1);

namespace App\Application\Admin\User;

use App\Application\Login\Register\UserRegistration;
use App\Application\Login\Register\UserRegistrationDto;
use App\Application\User\Account\EditAccount\AccountDetailsUpdater;
use App\Entity\User;

/** Administrative callers use the authorized UserAdministrationInterface. */
final readonly class UserAdministration
{
    public function __construct(private AccountDetailsUpdater $detailsUpdater, private UserRegistration $registration)
    {
    }

    /** @return User|array<string, string> */
    public function create(UserRegistrationDto $details, string $role): User|array
    {
        return $this->registration->register($details, $role);
    }

    /** @return array<string, string> Form errors keyed by field name. */
    public function updateAccount(User $user, string $username, string $email): array
    {
        return $this->detailsUpdater->updateAccount($user, $username, $email);
    }
}
