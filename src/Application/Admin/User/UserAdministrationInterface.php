<?php

declare(strict_types=1);

namespace App\Application\Admin\User;

use App\Entity\User;

interface UserAdministrationInterface
{
    /** @return array<string, string> Form errors keyed by field name. */
    public function updateAccount(User $user, string $username, string $email): array;
}
