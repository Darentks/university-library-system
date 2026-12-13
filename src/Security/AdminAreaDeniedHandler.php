<?php

declare(strict_types=1);

namespace App\Security;

use App\Security\Voter\UserManagementVoter;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Http\Authorization\AccessDeniedHandlerInterface;

/** Sends students and lecturers who open an admin page to the home page. Every other refusal stays a 403. */
final readonly class AdminAreaDeniedHandler implements AccessDeniedHandlerInterface
{
    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urls,
    ) {
    }

    #[\Override]
    public function handle(Request $request, AccessDeniedException $accessDeniedException): ?RedirectResponse
    {
        if (preg_match('#^/admin(/|$)#', $request->getPathInfo()) !== 1
            || $this->security->isGranted(UserManagementVoter::ADMIN_AREA_ACCESS)) {
            return null;
        }

        return new RedirectResponse($this->urls->generate('app_home'), RedirectResponse::HTTP_SEE_OTHER);
    }
}
