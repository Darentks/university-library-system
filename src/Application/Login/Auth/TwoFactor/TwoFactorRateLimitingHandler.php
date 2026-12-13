<?php

declare(strict_types=1);

namespace App\Application\Login\Auth\TwoFactor;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

final readonly class TwoFactorRateLimitingHandler implements AuthenticationFailureHandlerInterface
{
    private const string ATTEMPTS = 'library.2fa_failed_attempts';
    private const int MAX_ATTEMPTS = 3;

    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urls,
    ) {
    }

    #[\Override]
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        $token = $this->security->getToken();
        $attempts = $token->hasAttribute(self::ATTEMPTS) ? $token->getAttribute(self::ATTEMPTS) : 0;

        if ($attempts + 1 >= self::MAX_ATTEMPTS) {
            $logout = $this->security->logout(false);
            $response = new RedirectResponse($this->urls->generate('app_login'));

            foreach ($logout?->headers->getCookies() ?? [] as $cookie) {
                $response->headers->setCookie($cookie);
            }

            return $response;
        }

        $token->setAttribute(self::ATTEMPTS, $attempts + 1);
        $request->getSession()->set(SecurityRequestAttributes::AUTHENTICATION_ERROR, $exception);

        return new RedirectResponse($this->urls->generate('2fa_login'));
    }
}
