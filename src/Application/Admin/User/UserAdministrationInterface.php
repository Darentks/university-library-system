<?php

declare(strict_types=1);

namespace App\Application\Admin\User;

use App\Application\Login\Register\UserRegistrationDto;
use App\Entity\User;

interface UserAdministrationInterface
{
    /** @return User|array<string, string> */
    public function create(UserRegistrationDto $details, string $role): User|array;

    /** @return array<string, string> Form errors keyed by field name. */
    public function updateAccount(User $user, string $username, string $email): array;

    public function changeRole(User $user, string $role): void;

    public function block(User $user): void;

    public function restore(User $user): void;

    public function deletePermanently(User $user): void;
}
