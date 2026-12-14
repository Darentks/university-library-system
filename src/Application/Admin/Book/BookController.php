<?php

declare(strict_types=1);

namespace App\Application\Admin\Book;

use App\Entity\Book;
use App\Entity\Book\Alias;
use App\Entity\Book\Alias\AliasSet;
use App\Entity\Book\Alias\AliasSetPrimary;
use App\Entity\Book\Author;
use App\Entity\Book\BookCondition;
use App\Entity\Book\Edition;
use App\Entity\Book\Edition\EditionGroup;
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
    private const array CATALOGUE_TYPES = [
        'authors' => Author::class,
        'publishers' => Publisher::class,
        'works' => Work::class,
        'series' => Series::class,
    ];

    #[Route('', name: 'app_admin_books', methods: ['GET'])]
    public function index(
        Request $request,
        DataTableFactory $dataTableFactory,
        EntityManagerInterface $em,
        CatalogueDraft $draft,
    ): Response {
        $table = $dataTableFactory
            ->createFromType(BookTableType::class)
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/book/books.html.twig', [
            'datatable' => $table,
            'entryForm' => $draft->entryForm(),
            'draftChoices' => $draft->choices() + [
                'conditions' => $em->getRepository(BookCondition::class)->findBy([], ['label' => 'ASC']),
            ],
        ]);
    }

    #[Route('/draft-options/{type}', name: 'app_admin_book_draft_options', requirements: [
        'type' => 'languages|authors|publishers|groups|works|series|editions',
    ], methods: ['GET'])]
    public function draftOptions(string $type, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $entity = match ($type) {
            'languages' => Language::class,
            'editions' => Edition::class,
            'groups' => EditionGroup::class,
            default => self::CATALOGUE_TYPES[$type] ?? throw $this->createNotFoundException(),
        };
        $term = trim($request->query->getString('q'));
        if (mb_strlen($term) > 255) {
            return $this->json([]);
        }

        $query = $em->createQueryBuilder()->from($entity, 'entry');
        $label = 'entry.label';
        if ($entity === Language::class) {
            $query->where("entry.isoCode1 IS NOT NULL AND TRIM(entry.isoCode1) <> ''");
        } else {
            $label = 'alias.name';
            $query
                ->join('entry.aliasSet', 'aliases')
                ->join('aliases.primary', 'primaryAlias')
                ->join('primaryAlias.alias', 'alias')
                ->where('entry.deletedAt IS NULL');
        }

        $filter = "LOWER($label) LIKE :term ESCAPE '!'";
        if ($entity === Edition::class && preg_match('/^#?([0-9]{1,10})$/', $term, $id)) {
            $filter = '('.$filter.' OR entry.id = :id)';
            $query->setParameter('id', (int) $id[1], Types::INTEGER);
        }

        $page = max(1, min(1000000, $request->query->getInt('page', 1)));
        $matches = $query
            ->select('entry.id AS id', $label.' AS label')
            ->andWhere($filter)
            ->setParameter('term', '%'.strtr(mb_strtolower($term), ['!' => '!!', '%' => '!%', '_' => '!_']).'%', Types::STRING)
            ->orderBy($label, 'ASC')
            ->addOrderBy('entry.id', 'ASC')
            ->setFirstResult(($page - 1) * 15)
            ->setMaxResults(15)
            ->getQuery()
            ->getArrayResult();

        return $this->json($matches);
    }

    #[Route('/draft-options/{type}', name: 'app_admin_book_create_option', requirements: [
        'type' => 'authors|publishers|works|series',
    ], methods: ['POST'])]
    public function createOption(string $type, Request $request, EntityManagerInterface $em, CatalogueDraft $draft): JsonResponse
    {
        $class = self::CATALOGUE_TYPES[$type] ?? throw $this->createNotFoundException();
        $form = $draft->entryForm()->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->json(['error' => 'Check the name and try again. If the problem persists, reload the page.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $entry = new $class();
        $set = new AliasSet();
        $alias = new Alias();
        $alias->name = $form->get('name')->getData();
        $alias->set = $set;
        $set->aliases->add($alias);
        $set->primary = new AliasSetPrimary();
        $set->primary->set = $set;
        $set->primary->alias = $alias;
        $entry->aliasSet = $set;
        $em->persist($entry);
        $em->flush();

        return $this->json(['id' => $entry->id, 'label' => $alias->name], Response::HTTP_CREATED);
    }

    #[Route('/new', name: 'app_admin_book_create', methods: ['GET', 'POST'])]
    public function create(Request $request, EntityManagerInterface $em): Response
    {
        return $this->saveCopy($request, $em);
    }

    #[Route('/{id}', name: 'app_admin_book', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function details(Book $book, BorrowRepository $borrows): Response
    {
        if ($book->isDeleted()) {
            throw $this->createNotFoundException();
        }

        return $this->render('admin/book/book.html.twig', [
            'book' => $book,
            'onLoan' => $borrows->findActiveByBook($book) !== null,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_book_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Book $book, Request $request, EntityManagerInterface $em): Response
    {
        if ($book->isDeleted()) {
            throw $this->createNotFoundException();
        }

        return $this->saveCopy($request, $em, $book);
    }

    #[Route('/{id}/delete', name: 'app_admin_book_delete', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function delete(Book $book, Request $request, EntityManagerInterface $em, BorrowRepository $borrows): Response
    {
        if ($book->isDeleted()) {
            throw $this->createNotFoundException();
        }

        $form = $this->createFormBuilder(null, ['csrf_token_id' => 'delete_book_'.$book->id])
            ->getForm()
            ->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $deleted = $em->wrapInTransaction(function () use ($em, $book, $borrows): bool {
                $em->refresh($book, LockMode::PESSIMISTIC_WRITE);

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

        return $this->render('admin/book/book_copy_delete.html.twig', ['book' => $book, 'form' => $form]);
    }

    private function saveCopy(Request $request, EntityManagerInterface $em, ?Book $book = null): Response
    {
        $dto = new BookCopyDto();
        $dto->edition = $book?->edition;
        if (null === $book && $request->isMethod('GET') && $request->query->has('edition')) {
            $dto->edition = $em->getRepository(Edition::class)->findOneBy([
                'id' => $request->query->getInt('edition'),
                'deletedAt' => null,
            ]);
        }
        $dto->condition = $book?->condition;
        $dto->shelfLocation = $book?->shelfLocation;
        $dto->comment = $book?->comment;
        $form = $this->createForm(BookCopyDto::class, $dto)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $edition = $dto->edition;
            if ($edition === null || $edition->isDeleted()) {
                $form->get('editionId')->addError(new FormError('Choose an existing edition from the catalogue.'));
            } else {
                $copy = $em->wrapInTransaction(function () use ($book, $em, $dto, $edition): Book {
                    if ($book === null) {
                        $book = new Book();
                        $book->imageSet = null;
                        $em->persist($book);
                    } else {
                        $em->refresh($book, LockMode::PESSIMISTIC_WRITE);

                        if ($book->isDeleted()) {
                            throw $this->createNotFoundException();
                        }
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

        return $this->render('admin/book/book_copy_form.html.twig', ['book' => $book, 'form' => $form]);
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
