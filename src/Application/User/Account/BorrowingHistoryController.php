<?php

declare(strict_types=1);

namespace App\Application\User\Account;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\Exception\TimeoutExceptionInterface;

final class BorrowingHistoryController extends AbstractController
{
    #[Route('/api/account/borrowing-history', name: 'api_account_borrowing_history', methods: ['GET'])]
    public function history(#[CurrentUser] ?User $member, BorrowHistoryClient $borrow): JsonResponse
    {
        if ($member === null || !$this->isGranted('IS_AUTHENTICATED_FULLY')) {
            return $this->respond('F', ['message' => 'Sign in to view your borrowing history.'], 401);
        }

        if ($member->id === null || !ProfileBorrowAccess::allows($member)) {
            return $this->respond('F', ['message' => 'Borrowing history is available to Students and Lecturers.'], 403);
        }

        try {
            $loans = $borrow->forMember($member->id);
        } catch (TimeoutExceptionInterface) {
            return $this->respond('E', ['message' => 'The Borrow service timed out.'], 504);
        } catch (ExceptionInterface|\UnexpectedValueException) {
            return $this->respond('E', ['message' => 'Borrowing history is temporarily unavailable.'], 502);
        }

        return $this->respond('S', ['data' => ['borrows' => $loans]], 200);
    }

    /** @param array<string, mixed> $payload */
    private function respond(string $status, array $payload, int $httpStatus): JsonResponse
    {
        return $this->json([
            'status' => $status,
            'timestamp' => (new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->format('Y-m-d\TH:i:s\Z'),
        ] + $payload, $httpStatus, ['Cache-Control' => 'no-store']);
    }
}
