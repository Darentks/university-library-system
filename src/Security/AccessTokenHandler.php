<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use Override;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

readonly class AccessTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(
        #[Autowire(env: 'API_KEY')]
        private string $apiKey
    ) {
    }

    #[Override]
    public function getUserBadgeFrom(string $accessToken): UserBadge
    {
        if ($accessToken != $this->apiKey) {
            throw new BadCredentialsException('Invalid credentials.');
        }

        return new UserBadge("1", function ($_): UserInterface  {
            $user = new User();
            $user->username = 'API';
            $user->email = 'api@localhost';
            $user->roles = [User::ROLE_ADMIN];
            return $user;
        });
    }
}
