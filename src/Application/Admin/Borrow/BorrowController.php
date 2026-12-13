<?php

declare(strict_types=1);

namespace App\Application\Admin\Borrow;

use App\Application\Admin\Borrow\Service\BorrowReminderService;
use App\Application\Admin\Borrow\Service\BorrowService;
use App\Application\Admin\Borrow\Strategy\LateFeeCalculator;
use App\Entity\Book;
use App\Entity\Borrow;
use App\Entity\User;
use App\Repository\BorrowRepository;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;
use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class BorrowController extends AbstractController
{
    public function __construct(
        private readonly BorrowService $borrowService,
        private readonly LateFeeCalculator $feeCalculator,
    ) {
    }

    private function canManage(): bool
    {
        return $this->isGranted('ROLE_ADMIN')
            || $this->isGranted('ROLE_STAFF');
    }

    private function eligible(User $user): bool
    {
        return (bool) array_intersect(
            [User::ROLE_STUDENT, User::ROLE_LECTURER],
            $user->getRoles()
        );
    }

    #[Route(
        '/admin/borrows',
        name: 'app_admin_borrows',
        methods: ['GET']
    )]
    public function index(
        Request $request,
        DataTableFactory $dataTableFactory
    ): Response {
        if (!$this->canManage()) {
            throw $this->createAccessDeniedException();
        }

        $table = $dataTableFactory
            ->createFromType(BorrowTableType::class)
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render(
            '@Admin/borrow/index.html.twig',
            ['datatable' => $table]
        );
    }

    #[Route(
        '/api/borrows/members',
        name: 'api_borrow_members',
        methods: ['GET']
    )]
    public function members(
        Request $request,
        EntityManagerInterface $em,
        BorrowRepository $repository
    ): JsonResponse {
        if (!$this->canManage()) {
            return $this->json([
                'status' => 'F',
                'message' => 'Forbidden',
            ], 403);
        }

        $q = trim($request->query->getString('q'));

        $qb = $em->createQueryBuilder()
            ->select('u')
            ->from(User::class, 'u')
            ->where('u.deletedAt IS NULL')
            ->orderBy('u.id', 'ASC');

        if ($q !== '') {
            $qb->andWhere(
                ctype_digit($q)
                    ? '(u.id = :id OR LOWER(u.username) LIKE :q)'
                    : 'LOWER(u.username) LIKE :q'
            )->setParameter(
                'q',
                '%'.mb_strtolower($q).'%'
            );

            if (ctype_digit($q)) {
                $qb->setParameter('id', (int) $q);
            }
        }

        // Roles are stored as an array; filter in PHP
        // for database portability.
        $items = [];
        $offset = max(0, $request->query->getInt('offset'));
        $eligibleCount = 0;

        foreach ($qb->getQuery()->toIterable() as $user) {
            if (!$this->eligible($user)) {
                continue;
            }

            if ($eligibleCount++ < $offset) {
                continue;
            }

            if (count($items) === 20) {
                return $this->json([
                    'status' => 'S',
                    'data' => $items,
                    'more' => true,
                ]);
            }

            $limit = $this->borrowService
                ->getMaxBorrowLimit($user);

            $active = $repository
                ->countActiveByUser($user);

            $items[] = [
                'id' => $user->id,
                'username' => $user->username,
                'role' => in_array(
                    User::ROLE_LECTURER,
                    $user->getRoles(),
                    true
                ) ? 'Lecturer' : 'Student',
                'active' => $active,
                'limit' => $limit,
                'remaining' => max(0, $limit - $active),
                'unpaid' => $this->borrowService
                    ->getTotalUnpaidLateFeeForUser($user),
            ];
        }

        return $this->json([
            'status' => 'S',
            'data' => $items,
            'more' => false,
        ]);
    }

    #[Route(
        '/api/borrows/batch',
        name: 'api_borrow_batch',
        methods: ['POST']
    )]
    public function batch(
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        if (!$this->canManage()) {
            return $this->json([
                'status' => 'F',
                'message' => 'Forbidden',
            ], 403);
        }

        if (!$this->isCsrfTokenValid(
            'borrow_batch',
            $request->headers->get('X-CSRF-Token', '')
        )) {
            return $this->json([
                'status' => 'F',
                'message' => 'Invalid security token. Refresh the page.',
            ], 403);
        }

        $payload = json_decode($request->getContent(), true);

        $userId = $payload['userId'] ?? null;
        $ids = $payload['bookIds'] ?? null;

        if (
            !is_int($userId)
            || $userId < 1
            || !is_array($ids)
            || !array_is_list($ids)
            || count($ids) < 1
            || count($ids) > 10
        ) {
            return $this->json([
                'status' => 'F',
                'message' => 'Select a member and 1 to 10 books.',
            ], 422);
        }

        foreach ($ids as $id) {
            if (!is_int($id) || $id < 1) {
                return $this->json([
                    'status' => 'F',
                    'message' => 'Invalid book ID.',
                ], 422);
            }
        }

        if (count(array_unique($ids)) !== count($ids)) {
            return $this->json([
                'status' => 'F',
                'message' => 'Duplicate books.',
            ], 422);
        }

        $user = $em->find(User::class, $userId);

        if (
            !$user
            || $user->getDeletedAt() !== null
            || !$this->eligible($user)
        ) {
            return $this->json([
                'status' => 'F',
                'message' => 'Select an eligible student or lecturer.',
            ], 422);
        }

        $books = [];

        foreach ($ids as $id) {
            $book = $em->find(Book::class, $id);

            if (!$book || $book->getDeletedAt() !== null) {
                return $this->json([
                    'status' => 'F',
                    'message' => sprintf(
                        'Book #%d not found.',
                        $id
                    ),
                ], 422);
            }

            $books[] = $book;
        }

        try {
            $records = $this->borrowService
                ->borrowBooks($user, $books);

            return $this->json([
                'status' => 'S',
                'data' => [
                    'count' => count($records),
                    'borrows' => array_map(
                        static fn (Borrow $b) => [
                            'id' => $b->id,
                            'bookId' => $b->book->id,
                            'dueAt' => $b->dueAt->format(
                                'Y-m-d H:i:s'
                            ),
                        ],
                        $records
                    ),
                ],
            ], 201);
        } catch (DomainException $e) {
            return $this->json([
                'status' => 'F',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    #[Route(
        '/api/borrows/reminders/run',
        name: 'api_borrow_run_reminders',
        methods: ['POST']
    )]
    public function runReminders(
        BorrowReminderService $reminderService
    ): JsonResponse {
        if (!$this->canManage()) {
            return $this->json([
                'status' => 'F',
                'message' => 'Forbidden',
            ], 403);
        }

        return $this->json([
            'status' => 'S',
            'timestamp' => (new DateTimeImmutable())
                ->format('Y-m-d H:i:s'),
            'data' => $reminderService->sendAllReminders(),
        ]);
    }

    #[Route(
        '/api/borrows/{id}/late-fees',
        name: 'api_borrow_late_fee',
        methods: ['POST']
    )]
    public function addLateFee(
        Borrow $borrow,
        Request $request,
        #[CurrentUser] ?User $currentUser
    ): JsonResponse {
        if (!$currentUser instanceof User) {
            return $this->json([
                'status' => 'F',
                'message' => 'Unauthorized',
            ], 401);
        }

        if (!$this->canManage()) {
            return $this->json([
                'status' => 'F',
                'message' => 'Forbidden',
            ], 403);
        }

        $payload = json_decode(
            $request->getContent(),
            true
        ) ?: [];

        $action = (string) ($payload['action'] ?? 'pay');

        $reason = (string) (
            $payload['reason']
            ?? (
        $action === 'waive'
            ? 'Waived by staff'
            : 'Late fee payment'
        )
        );

        try {
            $entry = $action === 'waive'
                ? $this->borrowService->waiveRemainingLateFee(
                    $borrow,
                    $reason
                )
                : $this->borrowService->recordLateFeeEntry(
                    $borrow,
                    (string) ($payload['amount'] ?? '0.00'),
                    $reason
                );

            return $this->json([
                'status' => 'S',
                'timestamp' => (new DateTimeImmutable())
                    ->format('Y-m-d H:i:s'),
                'data' => [
                    'lateFeeId' => $entry?->id,
                    'amount' => $entry->amount ?? '0.00',
                    'reason' => $entry?->reason,
                    'borrow' => $this->serializeBorrow($borrow),
                ],
            ], 201);
        } catch (DomainException $e) {
            return $this->json([
                'status' => 'F',
                'timestamp' => (new DateTimeImmutable())
                    ->format('Y-m-d H:i:s'),
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeBorrow(
        Borrow $borrow,
        ?DateTimeImmutable $asOf = null
    ): array {
        $status = $borrow->getStatus($asOf);

        return [
            'id' => $borrow->id,
            'bookId' => $borrow->book->id,
            'borrowedAt' => $borrow->borrowedAt
                ->format('Y-m-d H:i:s'),
            'dueAt' => $borrow->dueAt
                ->format('Y-m-d H:i:s'),
            'returnedAt' => $borrow->returnedAt
                ?->format('Y-m-d H:i:s'),
            'extendedFromId' => $borrow->extendedFrom?->id,
            'extensionCount' => $borrow->getExtensionCount(),
            'status' => $status->value,
            'statusLabel' => $status->label(),
            'daysOverdue' => $borrow->getDaysOverdue($asOf),
            'expectedLateFee' => $this->feeCalculator
                ->calculateExpectedFee($borrow, $asOf),
            'settledLateFee' => $this->feeCalculator
                ->calculateSettledFee($borrow),
            'remainingLateFee' => $this->feeCalculator
                ->calculateRemainingBalance($borrow, $asOf),
        ];
    }
}
