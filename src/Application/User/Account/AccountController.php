<?php

declare(strict_types=1);

namespace App\Application\User\Account;

use App\Application\Login\Auth\EmailAuth\AccountEmailType;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class AccountController extends AbstractController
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
}
