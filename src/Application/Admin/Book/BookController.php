<?php

declare(strict_types=1);

namespace App\Application\Admin\Book;

use App\Entity\Book;
use App\Entity\Book\Alias;
use App\Entity\Borrow;
use Doctrine\ORM\EntityManagerInterface;
use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/book')]
final class BookController extends AbstractController
{
    #[Route('', name: 'app_admin_books')]
    public function index(
        Request $request,
        DataTableFactory $dataTableFactory
    ): Response {
        $table = $dataTableFactory
            ->createFromType(BookTableType::class)
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/books.html.twig', [
            'datatable' => $table,
        ]);
    }

    #[Route(
        '/{id}',
        name: 'app_admin_book',
        requirements: ['id' => '\d+']
    )]
    public function details(): Response
    {
        return $this->render(
            'admin/book.html.twig'
        );
    }

    #[Route('/search', name: 'app_admin_book_search', methods: ['GET'], priority: 10)]
    public function search(
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        if (
            !$this->isGranted('ROLE_ADMIN')
            && !$this->isGranted('ROLE_STAFF')
        ) {
            return $this->json([
                'status' => 'F',
                'message' => 'Forbidden',
            ], Response::HTTP_FORBIDDEN);
        }
        $search = trim(
            $request->query->getString('q', '')
        );

        $availableOnly = $request->query
            ->getBoolean('availableOnly', false);

        $offset = max(
            0,
            $request->query->getInt('offset', 0)
        );

        $limit = 20;

        $qb = $em->createQueryBuilder()
            ->select(
                'book.id AS id',
                'book.shelfLocation AS location',
                'edition.id AS editionId',
                'aliasSet.id AS aliasSetId',
                'primaryAlias.name AS primaryTitle',
                'condition.label AS conditionLabel',
                'format.label AS formatLabel'
            )
            ->from(Book::class, 'book')
            ->leftJoin('book.condition', 'condition')
            ->leftJoin('book.edition', 'edition')
            ->leftJoin('edition.format', 'format')
            ->leftJoin('edition.aliasSet', 'aliasSet')
            ->leftJoin('aliasSet.primary', 'primaryEntry')
            ->leftJoin('primaryEntry.alias', 'primaryAlias')
            ->where('book.deletedAt IS NULL')
            ->orderBy('book.id', 'ASC');

        /*
         * Search by:
         * - Primary book title
         * - Alternative book titles
         * - Physical book ID
         * - Shelf location
         */
        if ($search !== '') {
            $aliasSearchQuery = $em
                ->createQueryBuilder()
                ->select('searchAlias.id')
                ->from(Alias::class, 'searchAlias')
                ->where('searchAlias.set = aliasSet')
                ->andWhere(
                    'LOWER(searchAlias.name) LIKE :search'
                );

            $conditions = $qb->expr()->orX(
                'LOWER(primaryAlias.name) LIKE :search',
                'LOWER(book.shelfLocation) LIKE :search',
                $qb->expr()->exists(
                    $aliasSearchQuery->getDQL()
                )
            );

            $qb->setParameter(
                'search',
                '%' . mb_strtolower($search) . '%'
            );

            $normalizedId = ltrim($search, '#');

            if (
                $normalizedId !== ''
                && ctype_digit($normalizedId)
            ) {
                $conditions->add(
                    'book.id = :bookId'
                );

                $qb->setParameter(
                    'bookId',
                    (int) $normalizedId
                );
            }

            $qb->andWhere($conditions);
        }

        $activeBorrowRows = $em
            ->createQueryBuilder()
            ->select(
                'DISTINCT IDENTITY(activeBorrow.book) AS bookId'
            )
            ->from(Borrow::class, 'activeBorrow')
            ->where('activeBorrow.returnedAt IS NULL')
            ->andWhere('activeBorrow.deletedAt IS NULL')
            ->getQuery()
            ->getArrayResult();

        $borrowedBookIds = array_map(
            static fn (array $row): int =>
            (int) $row['bookId'],
            $activeBorrowRows
        );

        $borrowedLookup = array_fill_keys(
            $borrowedBookIds,
            true
        );

        if (
            $availableOnly
            && $borrowedBookIds !== []
        ) {
            $qb->andWhere(
                $qb->expr()->notIn(
                    'book.id',
                    ':borrowedBookIds'
                )
            );

            $qb->setParameter(
                'borrowedBookIds',
                $borrowedBookIds
            );
        }

        $rows = $qb
            ->setFirstResult($offset)
            ->setMaxResults($limit + 1)
            ->getQuery()
            ->getArrayResult();

        $more = count($rows) > $limit;

        $rows = array_slice(
            $rows,
            0,
            $limit
        );

        $aliasSetIds = [];

        foreach ($rows as $row) {
            if ($row['aliasSetId'] !== null) {
                $aliasSetIds[] =
                    (int) $row['aliasSetId'];
            }
        }

        $aliasSetIds = array_values(
            array_unique($aliasSetIds)
        );

        $aliasesBySet = [];

        if ($aliasSetIds !== []) {
            $aliasRows = $em
                ->createQueryBuilder()
                ->select(
                    'IDENTITY(bookAlias.set) AS setId',
                    'bookAlias.name AS name'
                )
                ->from(Alias::class, 'bookAlias')
                ->where(
                    'IDENTITY(bookAlias.set) IN (:setIds)'
                )
                ->setParameter(
                    'setIds',
                    $aliasSetIds
                )
                ->orderBy('bookAlias.id', 'ASC')
                ->getQuery()
                ->getArrayResult();

            foreach ($aliasRows as $aliasRow) {
                $setId = (int) $aliasRow['setId'];

                $name = trim(
                    (string) $aliasRow['name']
                );

                if ($name === '') {
                    continue;
                }

                $aliasesBySet[$setId][] = $name;
            }
        }

        $books = [];

        foreach ($rows as $row) {
            $id = (int) $row['id'];

            $aliasSetId = $row['aliasSetId'] !== null
                ? (int) $row['aliasSetId']
                : null;

            $aliases = $aliasSetId !== null
                ? ($aliasesBySet[$aliasSetId] ?? [])
                : [];

            $aliases = array_values(
                array_unique($aliases)
            );

            $title = trim(
                (string) ($row['primaryTitle'] ?? '')
            );

            if ($title === '') {
                $title = $aliases[0] ?? '';
            }

            if ($title === '') {
                $title = sprintf(
                    'Book #%d',
                    $id
                );
            }

            $location = trim(
                (string) ($row['location'] ?? '')
            );

            $conditionLabel = trim(
                (string) ($row['conditionLabel'] ?? '')
            );

            $formatLabel = trim(
                (string) ($row['formatLabel'] ?? '')
            );

            $books[] = [
                'id' => $id,

                'title' => $title,

                'aliases' => $aliases,

                'location' => $location !== ''
                    ? $location
                    : 'Not specified',

                'conditionLabel' => $conditionLabel !== ''
                    ? $conditionLabel
                    : 'Unknown',

                'formatLabel' => $formatLabel !== ''
                    ? $formatLabel
                    : 'Unknown',

                'available' => !isset(
                    $borrowedLookup[$id]
                ),
            ];
        }

        return $this->json([
            'status' => 'S',
            'data' => $books,
            'more' => $more,
        ]);
    }
}
