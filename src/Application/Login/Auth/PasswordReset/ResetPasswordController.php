<?php

declare(strict_types=1);

namespace App\Application\Login\Auth\PasswordReset;

use App\Application\Login\Auth\ChangePasswordDto;
use App\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use SymfonyCasts\Bundle\ResetPassword\Controller\ResetPasswordControllerTrait;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;
use SymfonyCasts\Bundle\ResetPassword\Model\ResetPasswordToken;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

#[Route('/reset-password')]
class ResetPasswordController extends AbstractController
{
    use ResetPasswordControllerTrait;

    public function __construct(
        #[Autowire(env: 'MAILER_ACCOUNT_EMAIL')]
        private readonly string                       $fromEmail,
        #[Autowire(env: 'APP_NAME')]
        private readonly string                       $fromName,
        private readonly ResetPasswordHelperInterface $resetPasswordHelper,
        private readonly EntityManagerInterface       $entityManager,
        private readonly LoggerInterface              $logger,
    )
    {
    }

    /**
     * Display & process form to request a password reset.
     */
    #[Route('/', name: 'app_forgot_password_request', methods: ['GET', 'POST'])]
    public function request(Request $request, MailerInterface $mailer): Response
    {
        $resetPasswordRequestDto = new ResetPasswordRequestDto();

        $form = $this->createForm(ResetPasswordRequestDto::class, $resetPasswordRequestDto);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            return $this->processSendingPasswordResetEmail($resetPasswordRequestDto->email, $mailer);
        }

        return $this->render('login/login_password_reset.html.twig', [
            'requestForm' => $form,
        ]);
    }

    /**
     * Confirmation page after a user has requested a password reset.
     */
    #[Route('/check-email', name: 'app_check_email')]
    public function checkEmail(): Response
    {
        return $this->render('login/login_password_reset_sent.html.twig', [
            'resetToken' => $this->resetPasswordHelper->generateFakeResetToken(),
        ]);
    }

    /**
     * Validates and process the reset URL that the user clicked in their email.
     */
    #[Route('/reset/{token}', name: 'app_reset_password', methods: ['GET', 'POST'])]
    public function reset(Request $request, UserPasswordHasherInterface $passwordHasher, MailerInterface $mailer, TranslatorInterface $translator, ?string $token = null): Response
    {
        if ($token) {
            // We store the token in session and remove it from the URL, to avoid the URL being
            // loaded in a browser and potentially leaking the token to 3rd party JavaScript.
            $this->storeTokenInSession($token);

            return $this->redirectToRoute('app_reset_password');
        }

        $token = $this->getTokenFromSession();
        if (null === $token) {
            throw $this->createNotFoundException('No reset password token found in the URL or in the session.');
        }

        try {
            /** @var User $user */
            $user = $this->resetPasswordHelper->validateTokenAndFetchUser($token);
        } catch (ResetPasswordExceptionInterface $e) {
            $this->addFlash('reset_password_error', sprintf(
                '%s - %s',
                $translator->trans(ResetPasswordExceptionInterface::MESSAGE_PROBLEM_VALIDATE, [], 'ResetPasswordBundle'),
                $translator->trans($e->getReason(), [], 'ResetPasswordBundle')
            ));

            return $this->redirectToRoute('app_forgot_password_request');
        }

        $changePasswordDto = new ChangePasswordDto();

        // The token is valid; allow the user to change their password.
        $form = $this->createForm(ChangePasswordDto::class, $changePasswordDto);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $hash = $passwordHasher->hashPassword($user, $changePasswordDto->plainPassword);

            try {
                $this->entityManager->wrapInTransaction(function (EntityManagerInterface $entityManager) use ($user, $token, $hash): void {
                    $entityManager->lock($user, LockMode::PESSIMISTIC_WRITE);
                    $this->resetPasswordHelper->validateTokenAndFetchUser($token);
                    $this->resetPasswordHelper->removeResetRequest($token);
                    $user->password = $hash;
                });
            } catch (ResetPasswordExceptionInterface) {
                $this->cleanSessionAfterReset();
                $this->addFlash('reset_password_error', 'This password reset link is invalid or has expired.');

                return $this->redirectToRoute('app_forgot_password_request');
            }

            // The session is cleaned up after the password has been changed.
            $this->cleanSessionAfterReset();

            $email = new TemplatedEmail()
                ->from(new Address($this->fromEmail, $this->fromName))
                ->to($user->email)
                ->subject('Your password has been changed')
                ->htmlTemplate('email/password_reset.html.twig');

            try {
                $mailer->send($email);
            } catch (TransportExceptionInterface $exception) {
                $this->logger->warning('Failed to send password changed email.', ['exception_class' => $exception::class]);
            }

            return $this->redirectToRoute('app_home');
        }

        return $this->render('login/reset_password.html.twig', [
            'resetForm' => $form,
        ]);
    }

    private function processSendingPasswordResetEmail(string $emailFormData, MailerInterface $mailer): RedirectResponse
    {
        $user = $this->entityManager->getRepository(User::class)->findOneBy([
            'email' => $emailFormData,
        ]);

        // Do not reveal whether a user account was found or not.
        if ($user === null || !$user->emailVerified) {
            return $this->redirectToRoute('app_check_email');
        }

        $recipient = $user->email;
        try {
            $resetToken = $this->entityManager->getConnection()->transactional(function () use ($user, $recipient): ?ResetPasswordToken {
                $this->entityManager->refresh($user, LockMode::PESSIMISTIC_WRITE);

                // An email change may have removed all reset requests since this user was loaded.
                if ($user->email !== $recipient || !$user->emailVerified || $user->getDeletedAt() !== null) {
                    return null;
                }

                return $this->resetPasswordHelper->generateResetToken($user);
            });
        } catch (ResetPasswordExceptionInterface) {
            return $this->redirectToRoute('app_check_email');
        }

        if ($resetToken === null) {
            return $this->redirectToRoute('app_check_email');
        }

        $email = new TemplatedEmail()
            ->from(new Address($this->fromEmail, $this->fromName))
            ->to($recipient)
            ->subject('Your password reset request')
            ->htmlTemplate('email/password_reset_link.html.twig')
            ->context([
                'resetToken' => $resetToken,
            ]);

        try {
            $mailer->send($email);
        } catch (TransportExceptionInterface $exception) {
            $this->logger->warning('Failed to send password reset email.', ['exception_class' => $exception::class]);
        }

        return $this->redirectToRoute('app_check_email');
    }
}
