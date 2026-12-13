<?php

declare(strict_types=1);

namespace App\Application\Login\Register;

use App\Application\User\Account\AccountEmail;
use App\Entity\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/register')]
final class RegistrationController extends AbstractController
{
    #[Route('', name: 'app_register', methods: ['GET', 'POST'])]
    public function index(Request $request, UserRegistration $registration, AccountEmail $accountEmail): Response
    {
        $data = new UserRegistrationDto();
        $form = $this->createForm(UserRegistrationDto::class, $data, [
            'csrf_protection' => true,
            'csrf_token_id' => 'register',
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $result = $registration->register($data);

                if ($result instanceof User) {
                    try {
                        $sent = $accountEmail->sendVerificationLink($result);
                    } catch (TransportExceptionInterface) {
                        $sent = false;
                    }

                    if ($sent) {
                        $this->addFlash('success', 'Account created. Sign in, then open the verification link we emailed you.');
                    } else {
                        $this->addFlash('verification_error', 'Account created. Sign in and request a new verification link from your profile.');
                    }

                    return $this->redirectToRoute('app_login', status: Response::HTTP_SEE_OTHER);
                }

                foreach ($result as $field => $message) {
                    $form->get($field)->addError(new FormError($message));
                }
            } catch (UniqueConstraintViolationException) {
                $form->addError(new FormError('This username or email is already in use.'));
            }
        }

        return $this->render('login/register.html.twig', ['form' => $form]);
    }
}
