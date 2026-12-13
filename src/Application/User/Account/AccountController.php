<?php

declare(strict_types=1);

namespace App\Application\User\Account;

use App\Application\Login\Auth\EmailAuth\AccountEmailType;
use App\Application\User\Account\EditAccount\AccountDetailsDto;
use App\Application\User\Account\EditAccount\AccountDetailsUpdater;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class AccountController extends AbstractController implements UserCheckerInterface
{
    #[Route('/profile', name: 'app_profile', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function profile(#[CurrentUser] User $user): Response
    {
        return $this->render('user/profile.html.twig', [
            'user' => $user,
            'emailForm' => $this->createForm(AccountEmailType::class),
        ]);
    }

    #[Route('/account/edit', name: 'app_account_edit', methods: ['GET', 'POST'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function edit(Request $request, #[CurrentUser] User $user, AccountDetailsUpdater $updater): Response
    {
        $form = $this->usernameForm($user);
        $details = $form->getData();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($updater->updateUsername($user, $details->username)) {
                $this->addFlash('account_username', 'Your username was saved.');

                return $this->redirectToRoute('app_account_edit', status: Response::HTTP_SEE_OTHER);
            }

            $form->get('username')->addError(new FormError('This username is already in use.'));
        }

        return $this->renderEditor($user, username: $form);
    }

    #[\Override]
    public function checkPreAuth(UserInterface $user): void
    {
        if ($user instanceof User && $user->isDeleted()) {
            throw new CustomUserMessageAccountStatusException('Invalid credentials.');
        }
    }

    #[\Override]
    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        $this->checkPreAuth($user);
    }

    private function renderEditor(User $user, ?FormInterface $username = null): Response
    {
        return $this->render('user/account_edit.html.twig', [
            'form' => $username ?? $this->usernameForm($user),
        ]);
    }

    private function usernameForm(User $user): FormInterface
    {
        $details = new AccountDetailsDto();
        $details->username = $user->username;

        return $this->createForm(AccountDetailsDto::class, $details, [
            'action' => $this->generateUrl('app_account_edit'),
            'csrf_token_id' => 'account_details',
        ]);
    }
}
