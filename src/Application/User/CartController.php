<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Entity\Book\Edition;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route('/cart')]
final class CartController extends AbstractController
{
    private const string SESSION_KEY = 'library_cart';

    #[Route('', name: 'app_cart', methods: ['GET'])]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        $editionIds = array_keys($request->getSession()->get(self::SESSION_KEY, []));
        $books = $editionIds === [] ? [] : $em->createQueryBuilder()
            ->select('edition.id AS id', 'bookAlias.name AS title', 'editionFormat.label AS format')
            ->from(Edition::class, 'edition')
            ->join('edition.aliasSet', 'aliasSet')
            ->join('aliasSet.primary', 'primaryTitle')
            ->join('primaryTitle.alias', 'bookAlias')
            ->leftJoin('edition.format', 'editionFormat')
            ->where('edition.id IN (:editionIds)')
            ->andWhere('edition.deletedAt IS NULL')
            ->setParameter('editionIds', $editionIds, ArrayParameterType::INTEGER)
            ->orderBy('bookAlias.name', 'ASC')
            ->getQuery()->getArrayResult();

        return $this->render('user/cart.html.twig', ['books' => $books]);
    }

    #[Route('/{id}/{action}', name: 'app_cart_update', requirements: ['id' => '\d+', 'action' => 'add|remove'], methods: ['POST'])]
    #[IsCsrfTokenValid('cart_update', tokenKey: '_csrf_token')]
    public function update(int $id, string $action, Request $request, EntityManagerInterface $em): Response
    {
        $session = $request->getSession();
        $items = $session->get(self::SESSION_KEY, []);

        if ($action === 'add') {
            if ($em->getRepository(Edition::class)->count(['id' => $id, 'deletedAt' => null]) === 0) {
                throw $this->createNotFoundException('Book not found.');
            }

            $items[$id] = true;
        } else {
            unset($items[$id]);
        }

        $session->set(self::SESSION_KEY, $items);

        return $this->redirectToRoute('app_cart', status: Response::HTTP_SEE_OTHER);
    }
}
