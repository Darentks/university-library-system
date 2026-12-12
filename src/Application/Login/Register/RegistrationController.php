<?php

declare(strict_types=1);

namespace App\Application\User\Account\RegisterAccount;

use App\Entity\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/register')]
final class RegistrationController extends AbstractController
{
    #[Route('', name: 'app_register', methods: ['GET', 'POST'])]
    public function index(Request $request, UserRegistration $registration, Security $security): Response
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
                    if ($security->getToken() === null) {
                        $security->login($result, 'form_login');
                    }

                    return $this->redirectToRoute(
                        $this->isGranted('IS_AUTHENTICATED_FULLY') ? 'app_home' : 'app_login',
                        status: Response::HTTP_SEE_OTHER,
                    );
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
