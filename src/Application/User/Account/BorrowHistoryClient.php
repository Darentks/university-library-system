<?php

declare(strict_types=1);

namespace App\Application\User\Account;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class BorrowHistoryClient
{
    private const array LOAN_FIELDS = [
        'bookId', 'editionId', 'bookTitle', 'coverUrl',
        'statusLabel', 'borrowedAt', 'dueAt', 'returnedAt',
    ];

    public function __construct(
        private HttpClientInterface $http,
        private ProfileBorrowAccess $access,
        #[Autowire('%env(default::BORROW_HISTORY_INTERNAL_ORIGIN)%')]
        private ?string $origin,
    ) {
    }

    /** @return list<array<string, mixed>> */
    public function forMember(int $memberId): array
    {
        $response = $this->http->request('GET', rtrim($this->origin ?? 'http://php', '/').ProfileBorrowAccess::PATH, [
            'headers' => [
                'Accept' => 'application/json',
                ProfileBorrowAccess::HEADER => $this->access->issue($memberId),
            ],
            'max_redirects' => 0,
            'timeout' => 10,
            'max_duration' => 15,
        ]);

        if ($response->getStatusCode() !== 200) {
            throw new \UnexpectedValueException('Borrow did not return a successful response.');
        }

        $history = $response->toArray();
        if (($history['status'] ?? null) !== 'S' || ($history['userId'] ?? null) !== $memberId
            || !is_array($history['borrows'] ?? null) || !array_is_list($history['borrows'])) {
            throw new \UnexpectedValueException('Invalid borrowing history response.');
        }

        $fields = array_flip(self::LOAN_FIELDS);

        return array_map(static function (mixed $loan) use ($fields): array {
            if (!is_array($loan) || !is_int($loan['id'] ?? null) || array_diff_key($fields, $loan) !== []) {
                throw new \UnexpectedValueException('Invalid borrowing history record.');
            }

            return [
                'borrowId' => $loan['id'],
                'borrowedAt' => self::utc($loan['borrowedAt']),
                'dueAt' => self::utc($loan['dueAt']),
                'returnedAt' => $loan['returnedAt'] === null ? null : self::utc($loan['returnedAt']),
            ] + array_intersect_key($loan, $fields);
        }, $history['borrows']);
    }

    /** Borrow sends "Y-m-d H:i:s" in the server's timezone; this API uses ISO 8601 in UTC. */
    private static function utc(mixed $date): string
    {
        $parsed = is_string($date) ? \DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $date) : false;
        if ($parsed === false) {
            throw new \UnexpectedValueException('Invalid borrowing history date.');
        }

        return $parsed->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    }
}
