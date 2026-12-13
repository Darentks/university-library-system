<?php

declare(strict_types=1);

namespace App\Application\Admin\Borrow;

use App\Application\Admin\Borrow\Service\BorrowReminderService;
use App\Application\Admin\Borrow\Service\BorrowService;
use App\Application\Admin\Borrow\Strategy\LateFeeCalculator;
use App\Entity\Borrow;
use App\Entity\User;
use DateTimeImmutable;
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

    #[Route('/admin/borrows', name: 'app_admin_borrows', methods: ['GET'])]
    public function index(Request $request, DataTableFactory$dataTableFactory): Response
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_STAFF')) {
            throw $this->createAccessDeniedException();
        }

        $table =$dataTableFactory->createFromType(BorrowTableType::class)
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/borrows.html.twig', [
            'datatable' => $table,
        ]);
    }

    #[Route('/api/borrows/reminders/run', name: 'api_borrow_run_reminders', methods: ['POST'])]
    public function runReminders(BorrowReminderService $reminderService): JsonResponse
    {
        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_STAFF')) {
            return $this->json(['status' => 'F', 'message' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $result =$reminderService->sendAllReminders();

        return $this->json([
            'status' => 'S',
            'timestamp' => (new DateTimeImmutable())->format('Y-m-d H:i:s'),
            'data' => $result,
        ]);
    }

    #[Route('/api/borrows/{id}/late-fees', name: 'api_borrow_late_fee', methods: ['POST'])]
    public function addLateFee(Borrow $borrow, Request $request, #[CurrentUser] ?User $currentUser): JsonResponse
    {
        if (!$currentUser instanceof User) {
            return $this->json(['status' => 'F', 'message' => 'Unauthorized'], Response::HTTP_UNAUTHORIZED);
        }

        if (!$this->isGranted('ROLE_ADMIN') && !$this->isGranted('ROLE_STAFF')) {
            return $this->json(['status' => 'F', 'message' => 'Forbidden'], Response::HTTP_FORBIDDEN);
        }

        $payload = json_decode($request->getContent(), true) ?: [];$action = (string) ($payload['action'] ?? 'pay');$reason = (string) ($payload['reason'] ?? ($action === 'waive' ? 'Waived by staff' : 'Late fee payment'));

        try {
            $entry =$action === 'waive'
                ? $this->borrowService->waiveRemainingLateFee($borrow,$reason)
                : $this->borrowService->recordLateFeeEntry($borrow, (string) ($payload['amount'] ?? '0.00'),$reason);

            return $this->json([
                'status' => 'S',
                'timestamp' => (new DateTimeImmutable())->format('Y-m-d H:i:s'),
                'data' => [
                    'lateFeeId' => $entry?->id,
                    'amount' => $entry?->amount ?? '0.00',
                    'reason' => $entry?->reason,
                    'borrow' => $this->serializeBorrow($borrow),
                ],
            ], Response::HTTP_CREATED);
        } catch (DomainException $e) {
            return $this->json([
                'status' => 'F',
                'timestamp' => (new DateTimeImmutable())->format('Y-m-d H:i:s'),
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeBorrow(Borrow $borrow, ?DateTimeImmutable $asOf = null): array
    {
        $status = $borrow->getStatus($asOf);

        return [
            'id' => $borrow->id,
            'bookId' => $borrow->book->id,
            'borrowedAt' => $borrow->borrowedAt->format('Y-m-d H:i:s'),
            'dueAt' => $borrow->dueAt->format('Y-m-d H:i:s'),
            'returnedAt' => $borrow->returnedAt?->format('Y-m-d H:i:s'),
            'extendedFromId' => $borrow->extendedFrom?->id,
            'extensionCount' => $borrow->getExtensionCount(),
            'status' => $status->value,
            'statusLabel' => $status->label(),
            'daysOverdue' => $borrow->getDaysOverdue($asOf),
            'expectedLateFee' => $this->feeCalculator->calculateExpectedFee($borrow,$asOf),
            'settledLateFee' => $this->feeCalculator->calculateSettledFee($borrow),
            'remainingLateFee' => $this->feeCalculator->calculateRemainingBalance($borrow,$asOf),
        ];
    }
}
