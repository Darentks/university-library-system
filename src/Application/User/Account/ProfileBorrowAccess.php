<?php

declare(strict_types=1);

namespace App\Application\User\Account;

use App\Entity\User;
use Symfony\Component\HttpFoundation\UriSigner;

final readonly class ProfileBorrowAccess
{
    public const string PATH = '/api/borrows/me';
    public const string HEADER = 'X-Profile-Borrow-Access';

    public function __construct(private UriSigner $signer)
    {
    }

    public static function allows(User $user): bool
    {
        $roles = $user->getRoles();

        return !$user->isDeleted()
            && !in_array(User::ROLE_STAFF, $roles, true)
            && !in_array(User::ROLE_ADMIN, $roles, true)
            && (in_array(User::ROLE_STUDENT, $roles, true) || in_array(User::ROLE_LECTURER, $roles, true));
    }

    public function issue(int $memberId): string
    {
        return $this->signer->sign(self::PATH.'?profileMember='.$memberId, new \DateInterval('PT30S'));
    }

    public function memberId(string $credential): ?int
    {
        $uri = parse_url($credential);
        if ($uri === false || ($uri['path'] ?? null) !== self::PATH || !isset($uri['query'])
            || isset($uri['scheme']) || isset($uri['host']) || !$this->signer->check($credential)) {
            return null;
        }

        parse_str($uri['query'], $query);
        $id = filter_var($query['profileMember'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return isset($query['_expiration']) && $id !== false ? $id : null;
    }
}
