<?php

declare(strict_types=1);

namespace App\Application\Admin\Book;

use App\Entity\Book;
use App\Entity\Book\Alias;
use App\Entity\Book\Author;
use App\Entity\Book\BookCondition;
use App\Entity\Book\Edition;
use App\Entity\Book\Edition\EditionFormat;
use App\Entity\Book\Edition\EditionGroup;
use App\Entity\Book\Edition\EditionStatus;
use App\Entity\Book\Identifier\EditionIdentifierType;
use App\Entity\Book\Language;
use App\Entity\Book\Publisher;
use App\Entity\Book\Series;
use App\Entity\Book\Work;
use App\Entity\Borrow;
use App\Repository\BorrowRepository;
use App\Security\Voter\UserManagementVoter;
use DateTime;
use Doctrine\DBAL\LockMode;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/book')]
#[IsGranted(UserManagementVoter::ADMIN_AREA_ACCESS)]
final class BookController extends AbstractController
{
    #[Route('', name: 'app_admin_books', methods: ['GET'])]
    public function index(
        Request $request,
        DataTableFactory $dataTableFactory,
        EntityManagerInterface $em,
    ): Response {
        $table = $dataTableFactory
            ->createFromType(BookTableType::class)
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/books.html.twig', [
            'datatable' => $table,
            'draftChoices' => [
                'formats' => $em->getRepository(EditionFormat::class)->findBy([], ['label' => 'ASC']),
                'statuses' => $em->getRepository(EditionStatus::class)->findBy([], ['label' => 'ASC']),
                'conditions' => $em->getRepository(BookCondition::class)->findBy([], ['label' => 'ASC']),
                'identifierTypes' => $em->getRepository(EditionIdentifierType::class)->findBy([], ['label' => 'ASC']),
            ],
        ]);
    }

    #[Route('/draft-options/{type}', name: 'app_admin_book_draft_options', requirements: [
        'type' => 'languages|authors|publishers|groups|works|series',
    ], methods: ['GET'])]
    public function draftOptions(string $type, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $entity = match ($type) {
            'languages' => Language::class,
            'authors' => Author::class,
            'publishers' => Publisher::class,
            'groups' => EditionGroup::class,
            'works' => Work::class,
            'series' => Series::class,
            default => throw $this->createNotFoundException(),
        };
        $term = trim($request->query->getString('q'));
        if (mb_strlen($term) > 255) {
            return $this->json([]);
        }

        $query = $em->createQueryBuilder()->from($entity, 'entry');
        $label = 'entry.label';
        if ($entity !== Language::class) {
            $label = 'alias.name';
            $query
                ->join('entry.aliasSet', 'aliases')
                ->join('aliases.primary', 'primaryAlias')
                ->join('primaryAlias.alias', 'alias')
                ->where('entry.deletedAt IS NULL');
        }

        $matches = $query
            ->select('entry.id AS id', $label.' AS label')
            ->andWhere("LOWER($label) LIKE :term ESCAPE '!'")
            ->setParameter('term', '%'.strtr(mb_strtolower($term), ['!' => '!!', '%' => '!%', '_' => '!_']).'%', Types::STRING)
            ->orderBy($label, 'ASC')
            ->addOrderBy('entry.id', 'ASC')
            ->setMaxResults(15)
            ->getQuery()
            ->getArrayResult();

        return $this->json($matches);
    }

    #[Route('/new', name: 'app_admin_book_create', methods: ['GET', 'POST'])]
    public function create(Request $request, EntityManagerInterface $em): Response
    {
        return $this->saveCopy($request, $em);
    }

    #[Route('/{id}', name: 'app_admin_book', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function details(Book $book, BorrowRepository $borrows): Response
    {
        $this->checkNotDeleted($book);

        return $this->render('admin/book.html.twig', [
            'book' => $book,
            'onLoan' => $borrows->findActiveByBook($book) !== null,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_book_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Book $book, Request $request, EntityManagerInterface $em): Response
    {
        $this->checkNotDeleted($book);

        return $this->saveCopy($request, $em, $book);
    }

    #[Route('/{id}/delete', name: 'app_admin_book_delete', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function delete(Book $book, Request $request, EntityManagerInterface $em, BorrowRepository $borrows): Response
    {
        $this->checkNotDeleted($book);
        $form = $this->createFormBuilder(null, ['csrf_token_id' => 'delete_book_'.$book->id])
            ->getForm()
            ->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $deleted = $em->wrapInTransaction(function () use ($em, $book, $borrows): bool {
                $em->refresh($book, LockMode::PESSIMISTIC_WRITE);
                $this->checkNotDeleted($book);
                if ($borrows->findActiveByBook($book) !== null) {
                    return false;
                }

                $book->setDeletedAt(new DateTime());

                return true;
            });
            if ($deleted) {
                $this->addFlash('book_success', 'Book copy removed.');

                return $this->redirectToRoute('app_admin_books', status: Response::HTTP_SEE_OTHER);
            }

            $form->addError(new FormError('Return this copy before removing it.'));
        }

        return $this->render('admin/book_copy_delete.html.twig', ['book' => $book, 'form' => $form]);
    }

    private function saveCopy(Request $request, EntityManagerInterface $em, ?Book $book = null): Response
    {
        $dto = new BookCopyDto();
        $dto->editionId = $book?->edition->id;
        $dto->condition = $book?->condition;
        $dto->shelfLocation = $book?->shelfLocation;
        $dto->comment = $book?->comment;
        $form = $this->createForm(BookCopyDto::class, $dto)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $edition = $em->getRepository(Edition::class)->findOneBy(['id' => $dto->editionId, 'deletedAt' => null]);
            if ($edition === null) {
                $form->get('editionId')->addError(new FormError('Choose an existing edition from the catalogue.'));
            } else {
                $copy = $em->wrapInTransaction(function () use ($book, $em, $dto, $edition): Book {
                    if ($book === null) {
                        $book = new Book();
                        $book->imageSet = null;
                        $em->persist($book);
                    } else {
                        $em->refresh($book, LockMode::PESSIMISTIC_WRITE);
                        $this->checkNotDeleted($book);
                    }
                    assert($dto->condition !== null);
                    $book->edition = $edition;
                    $book->condition = $dto->condition;
                    $book->shelfLocation = $dto->shelfLocation;
                    $book->comment = $dto->comment;

                    return $book;
                });
                $this->addFlash('book_success', $book === null ? 'Book copy added.' : 'Book copy updated.');

                return $this->redirectToRoute('app_admin_book', ['id' => $copy->id], Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('admin/book_copy_form.html.twig', ['book' => $book, 'form' => $form]);
    }

    private function checkNotDeleted(Book $book): void
    {
        if ($book->isDeleted()) {
            throw $this->createNotFoundException('Book copy not found.');
        }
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
