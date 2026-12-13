<?php

declare(strict_types=1);

namespace App\Security;

use LogicException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class GuestEmailServiceToken
{
    public function __construct(#[Autowire('%kernel.secret%')] private string $appSecret)
    {
        if ($this->appSecret === '') {
            throw new LogicException('The guest email web service requires APP_SECRET.');
        }
    }

    public function authorization(): string
    {
        return 'GuestEmail '.hash_hmac('sha256', 'user-management:guest-email-lookup', $this->appSecret);
    }
}
