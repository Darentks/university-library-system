<?php

declare(strict_types=1);

namespace App\Application\User\Account;

use App\Application\User\Account\EditAccount\AccountDetailsDto;
use App\Application\User\Account\EditAccount\AccountDetailsUpdater;
use App\Application\User\Account\EditAccount\AccountEmailChange;
use App\Application\User\Account\EditAccount\AccountEmailDto;
use App\Application\User\Account\EditAccount\AccountPasswordDto;
use App\Application\User\Account\EditAccount\EmailTwoFactorPreferenceDto;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/account')]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
final class AccountController extends AbstractController
{
    #[Route('', name: 'app_account', methods: ['GET'])]
    public function index(#[CurrentUser] User $user): Response
    {
        return $this->render('user/profile.html.twig', ['user' => $user]);
    }

    #[Route('/edit', name: 'app_account_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, #[CurrentUser] User $user, AccountDetailsUpdater $updater): Response
    {
        $details = new AccountDetailsDto($user->username);
        $form = $this->createForm(AccountDetailsDto::class, $details, [
            'csrf_protection' => true,
            'csrf_token_id' => 'account_details',
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($updater->updateUsername($user, $details->username)) {
                $this->addFlash('account_username', 'Your username was saved.');
                return $this->redirectToRoute('app_account_edit', status: Response::HTTP_SEE_OTHER);            }

            $form->get('username')->addError(new FormError('This username is already in use.'));
        }

        return $this->renderEditor($user, username: $form);
    }

    #[Route('/email', name: 'app_account_email', methods: ['POST'])]
    public function email(Request $request, #[CurrentUser] User $user, AccountEmailChange $change, Security $security): Response
    {
        $details = new AccountEmailDto();
        $form = $this->emailForm($details);
        $form->handleRequest($request);

        if ($form->isSubmitted()
            && \count($form->getErrors()) === 0 && $form->get('email')->isValid()
            && $change->emailUnavailable($user, $details->email)
        ) {
            $form->get('email')->addError(new FormError(AccountEmailChange::EMAIL_IN_USE));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $previousEmail = $user->email;
            $error = $change->request($user, $details);
            if ($user->email !== $previousEmail && $user->email === $details->email) {
                return $this->signOutAfterChange($security, $error === null
                    ? 'Email updated. Sign in with the new address and open the verification link.'
                    : 'Email updated. Sign in with the new address and request a new verification link.');
            }

            if ($error === null) {
                $this->addFlash('account_email', 'Open the verification link sent to your new email address.');

                return $this->redirectToRoute('app_account_edit', status: Response::HTTP_SEE_OTHER);
            }

            $errorTarget = $error === AccountEmailChange::EMAIL_IN_USE ? $form->get('email') : $form;
            $errorTarget->addError(new FormError($error));
        }

        return $this->renderEditor($user, email: $form);
    }

    #[Route('/email/confirm/{token<[a-f0-9]{64}>}', name: 'app_account_email_confirm', methods: ['GET'])]
    public function reviewEmail(string $token, #[CurrentUser] User $user, AccountEmailChange $change): Response
    {
        if (!$change->isPending($user, $token)) {
            return new Response('This email change link is invalid or has expired.', Response::HTTP_BAD_REQUEST);
        }

        return $this->render('user/account_email_confirm.html.twig', [
            'token' => $token,
            'email' => $user->pendingEmail,
        ], new Response(headers: ['Referrer-Policy' => 'no-referrer', 'Cache-Control' => 'no-store']));
    }

    #[Route('/email/confirm/{token<[a-f0-9]{64}>}', name: 'app_account_email_apply', methods: ['POST'])]
    #[IsCsrfTokenValid('account_email_confirm', tokenKey: '_csrf_token')]
    public function confirmEmail(string $token, #[CurrentUser] User $user, AccountEmailChange $change, Security $security): Response
    {
        if (!$change->confirm($user, $token)) {
            return new Response('This email change link is invalid, has expired, or the address is already in use.', Response::HTTP_BAD_REQUEST);
        }

        return $this->signOutAfterChange($security, 'Email updated. Sign in with your new address.');
    }

    #[Route('/password', name: 'app_account_password', methods: ['POST'])]
    public function password(Request $request, #[CurrentUser] User $user, AccountDetailsUpdater $updater, Security $security): Response
    {
        $details = new AccountPasswordDto();
        $form = $this->passwordForm($details);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($updater->updatePassword($user, $details)) {
                return $this->signOutAfterChange($security, 'Password updated. Sign in with your new password.');
            }

            $form->get('currentPassword')->addError(new FormError('Your password changed. Sign in and try again.'));
        }

        return $this->renderEditor($user, password: $form);
    }

    #[Route('/email-two-factor', name: 'app_account_email_two_factor', methods: ['POST'])]
    public function emailTwoFactor(Request $request, #[CurrentUser] User $user, AccountDetailsUpdater $updater, Security $security): Response
    {
        $details = new EmailTwoFactorPreferenceDto($user->emailTwoFactorEnabled);
        $form = $this->emailTwoFactorForm($details);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $error = $updater->updateEmailTwoFactor($user, $details);
            if ($error === null) {
                return $this->signOutAfterChange($security, 'Email sign-in preference saved. Please sign in again.');
            }

            $form->addError(new FormError($error));
        }

        return $this->renderEditor($user, emailTwoFactor: $form);
    }

    private function renderEditor(User $user, ?FormInterface $username = null, ?FormInterface $email = null, ?FormInterface $password = null, ?FormInterface $emailTwoFactor = null): Response
    {
        return $this->render('user/account_edit.html.twig', [
            'form' => $username ?? $this->createForm(AccountDetailsDto::class, new AccountDetailsDto($user->username), [
                'action' => $this->generateUrl('app_account_edit'),
                'csrf_token_id' => 'account_details',
            ]),
            'emailForm' => $email ?? $this->emailForm(new AccountEmailDto()),
            'passwordForm' => $password ?? $this->passwordForm(new AccountPasswordDto()),
            'emailTwoFactorForm' => $emailTwoFactor ?? $this->emailTwoFactorForm(new EmailTwoFactorPreferenceDto($user->emailTwoFactorEnabled)),
        ]);
    }

    private function emailTwoFactorForm(EmailTwoFactorPreferenceDto $details): FormInterface
    {
        return $this->createForm(EmailTwoFactorPreferenceDto::class, $details, [
            'action' => $this->generateUrl('app_account_email_two_factor'),
            'csrf_token_id' => 'account_email_two_factor',
        ]);
    }

    private function emailForm(AccountEmailDto $details): FormInterface
    {
        return $this->createForm(AccountEmailDto::class, $details, [
            'action' => $this->generateUrl('app_account_email'),
            'csrf_token_id' => 'account_email',
        ]);
    }

    private function passwordForm(AccountPasswordDto $details): FormInterface
    {
        return $this->createForm(AccountPasswordDto::class, $details, [
            'action' => $this->generateUrl('app_account_password'),
            'csrf_token_id' => 'account_password',
        ]);
    }

    private function signOutAfterChange(Security $security, string $message): Response
    {
        $logout = $security->logout(false);
        $this->addFlash('success', $message);
        $response = $this->redirectToRoute('app_login', status: Response::HTTP_SEE_OTHER);

        foreach ($logout?->headers->getCookies() ?? [] as $cookie) {
            $response->headers->setCookie($cookie);
        }

        return $response;
    }
}
