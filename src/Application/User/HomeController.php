<?php

declare(strict_types=1);

namespace App\Application\User;

use App\Entity\Book\Edition;
use App\Entity\Facility;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    private const int PAGE_SIZE = 6;

    #[Route('/', name: 'app_home', methods: ['GET'])]
    #[Route('/book', name: 'app_catalogue', methods: ['GET'])]
    public function home(
        EntityManagerInterface $em,
        CatalogueCovers $coverProvider,
        #[MapQueryParameter] string $q = '',
        #[MapQueryParameter(filter: FILTER_VALIDATE_INT, options: ['min_range' => 1])] int $page = 1,
    ): Response {
        $search = trim(mb_substr($q, 0, 120));
        $catalogue = $em->createQueryBuilder()
            ->select('edition.id AS id', 'bookAlias.name AS title', 'editionFormat.label AS format', 'edition.pages AS pages')
            ->from(Edition::class, 'edition')
            ->join('edition.aliasSet', 'aliasSet')
            ->join('aliasSet.primary', 'primaryTitle')
            ->join('primaryTitle.alias', 'bookAlias')
            ->leftJoin('edition.format', 'editionFormat')
            ->where('edition.deletedAt IS NULL');

        if ($search !== '') {
            $catalogue->andWhere("bookAlias.name LIKE :title ESCAPE '!'")
                ->setParameter('title', '%'.strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']).'%', Types::STRING);
        }

        $total = (int) (clone $catalogue)->select('COUNT(edition.id)')->getQuery()->getSingleScalarResult();
        $lastPage = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min($page, $lastPage);
        $books = $catalogue->orderBy('bookAlias.name', 'ASC')
            ->addOrderBy('edition.id', 'ASC')
            ->setFirstResult(($page - 1) * self::PAGE_SIZE)
            ->setMaxResults(self::PAGE_SIZE)
            ->getQuery()->getArrayResult();

        $featuredSpaces = $em->createQueryBuilder()
            ->select('MIN(sample.id)')
            ->from(Facility::class, 'sample')
            ->where('sample.deletedAt IS NULL')
            ->andWhere('sample.status = :status')
            ->groupBy('sample.type');

        $spaces = $em->createQueryBuilder()
            ->select('facility.id AS id', 'facility.name AS name', 'facilityType.name AS type', 'facility.capacity AS capacity')
            ->from(Facility::class, 'facility')
            ->join('facility.type', 'facilityType')
            ->where('facility.id IN ('.$featuredSpaces->getDQL().')')
            ->setParameter('status', 'ACTIVE', Types::STRING)
            ->orderBy('facility.name', 'ASC')
            ->addOrderBy('facility.id', 'ASC')
            ->setMaxResults(3)
            ->getQuery()->getArrayResult();

        return $this->render('user/home.html.twig', [
            'books' => $books,
            'covers' => $coverProvider->forEditions(array_column($books, 'id')),
            'search' => $search,
            'total' => $total,
            'page' => $page,
            'lastPage' => $lastPage,
            'spaces' => $spaces,
        ]);
    }
}
