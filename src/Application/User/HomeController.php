<?php

declare(strict_types=1);

namespace App\Application\User;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class HomeController extends AbstractController
{
    #[Route('/profile', name: 'app_profile', methods: ['GET'])]
    #[IsGranted('IS_AUTHENTICATED_FULLY')]
    public function profile(): Response
    {
        return $this->redirectToRoute('app_account');
    }

    #[Route('/', name: 'app_home')]
    public function home(): Response
    {
        return $this->render('user/home.html.twig');
    }
}
