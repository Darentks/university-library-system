<?php

declare(strict_types=1);

namespace App\Application\Admin\Borrow;

use App\Application\Admin\Borrow\Strategy\LateFeeCalculator;
use App\Entity\Borrow;
use DateTimeImmutable;
use Doctrine\ORM\QueryBuilder;
use Omines\DataTablesBundle\Adapter\Doctrine\ORMAdapter;
use Omines\DataTablesBundle\Column\DateTimeColumn;
use Omines\DataTablesBundle\Column\TextColumn;
use Omines\DataTablesBundle\DataTable;
use Omines\DataTablesBundle\DataTableTypeInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class BorrowTableType implements DataTableTypeInterface
{
    public function __construct(
        private LateFeeCalculator $feeCalculator,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    #[\Override]
    public function configure(DataTable $dataTable, array $options): void
    {
        $now = new DateTimeImmutable();
        $filterUserId = isset($options['userId']) ? (int) $options['userId'] : null;

        $dataTable
            ->add('id', TextColumn::class, [
                'label' => '#',
                'render' => static fn (?string $value, Borrow $borrow): string => sprintf(
                    '<span class="text-secondary">%d</span>',
                    (int) $borrow->id
                ),
            ])
            ->add('member', TextColumn::class, [
                'label' => 'Member',
                'field' => 'u.username',
                'render' => static function (?string $value, Borrow $borrow): string {
                    $roles = $borrow->user->getRoles();
                    $roleBadge = match (true) {
                        in_array('ROLE_LECTURER', $roles, true) => '<span class="badge rounded-pill text-bg-info text-dark ms-1">Lecturer</span>',
                        in_array('ROLE_STUDENT', $roles, true) => '<span class="badge rounded-pill text-bg-dark border border-secondary text-light ms-1">Student</span>',
                        default => '',
                    };

                    return sprintf(
                        '<div class="d-flex align-items-center flex-wrap gap-1">
                            <span class="fw-medium">%s</span>
                            <span class="text-secondary small">(#%d)</span>
                            %s
                        </div>',
                        htmlspecialchars($borrow->user->username, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                        (int) $borrow->user->id,
                        $roleBadge
                    );
                },
            ])
            ->add('book', TextColumn::class, [
                'label' => 'Book',
                'field' => 'bk.id',
                'render' => static fn (?string $value, Borrow $borrow): string => sprintf(
                    'Book #%d',
                    (int) $borrow->book->id
                ),
            ])
            ->add('borrowedAt', DateTimeColumn::class, [
                'label' => 'Borrowed',
                'field' => 'b.createdAt',
                'format' => 'Y-m-d',
            ])
            ->add('dueAt', DateTimeColumn::class, [
                'label' => 'Due Date',
                'format' => 'Y-m-d',
                'render' => static function (?string $value, Borrow $borrow) use ($now): string {
                    $formatted = $borrow->dueAt->format('Y-m-d');
                    $class = $borrow->isActive() && $borrow->isOverdue($now)
                        ? 'text-danger fw-semibold'
                        : '';

                    return sprintf(
                        '<span class="%s">%s</span>',
                        $class,
                        htmlspecialchars($formatted, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                    );
                },
            ])
            ->add('status', TextColumn::class, [
                'label' => 'Status',
                'searchable' => false,
                'orderable' => false,
                'render' => static function (?string $value, Borrow $borrow) use ($now): string {
                    $status = $borrow->getStatus($now);
                    $daysOverdue = $borrow->getDaysOverdue($now);

                    $badgeClass = match ($status->value) {
                        'overdue' => 'danger',
                        'extended' => 'info text-dark',
                        'returned' => 'secondary',
                        default => 'primary',
                    };

                    $overdueSuffix = $daysOverdue > 0
                        ? sprintf(' <span class="text-danger small fw-medium">(%dd)</span>', $daysOverdue)
                        : '';

                    return sprintf(
                        '<span class="badge text-bg-%s">%s</span>%s',
                        $badgeClass,
                        htmlspecialchars($status->label(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                        $overdueSuffix
                    );
                },
            ])
            ->add('lateFee', TextColumn::class, [
                'label' => 'Late Fee (Rem / Exp)',
                'searchable' => false,
                'orderable' => false,
                'render' => function (?string $value, Borrow $borrow) use ($now): string {
                    $expected = $this->feeCalculator->calculateExpectedFee($borrow, $now);
                    $settled = $this->feeCalculator->calculateSettledFee($borrow);
                    $remaining = $this->feeCalculator->calculateRemainingBalance($borrow, $now);

                    $remainingClass = $remaining !== '0.00' ? 'text-danger fw-semibold' : 'text-light';
                    $settledHint = $settled !== '0.00'
                        ? sprintf('<div class="text-secondary small">Settled: RM %s</div>', htmlspecialchars($settled, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'))
                        : '';

                    return sprintf(
                        '<div class="lh-sm">
                            <div><span class="%s">RM %s</span> <span class="text-secondary">/ RM %s</span></div>
                            %s
                        </div>',
                        $remainingClass,
                        htmlspecialchars($remaining, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                        htmlspecialchars($expected, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                        $settledHint
                    );
                },
            ])
            ->add('actions', TextColumn::class, [
                'label' => 'Actions',
                'searchable' => false,
                'orderable' => false,
                'render' => function (?string $value, Borrow $borrow) use ($now): string {
                    $remaining = $this->feeCalculator->calculateRemainingBalance($borrow, $now);
                    $buttons = [];

                    if ($borrow->isActive()) {
                        if (!$borrow->isOverdue($now)) {
                            $extendUrl = $this->urlGenerator->generate('api_borrow_extend', ['id' => $borrow->id]);
                            $buttons[] = sprintf(
                                '<button type="button" class="btn btn-sm btn-outline-primary js-borrow-post" data-url="%s">Extend</button>',
                                htmlspecialchars($extendUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                            );
                        }

                        $returnUrl = $this->urlGenerator->generate('api_borrow_return', ['id' => $borrow->id]);
                        $buttons[] = sprintf(
                            '<button type="button" class="btn btn-sm btn-outline-success js-borrow-post" data-url="%s">Return</button>',
                            htmlspecialchars($returnUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                        );
                    }

                    if ($remaining !== '0.00') {
                        $feeUrl = $this->urlGenerator->generate('api_borrow_late_fee', ['id' => $borrow->id]);
                        $buttons[] = sprintf(
                            '<button type="button" class="btn btn-sm btn-warning js-fee-action" data-url="%s" data-action="pay" data-amount="%s">Pay</button>',
                            htmlspecialchars($feeUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                            htmlspecialchars($remaining, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                        );
                        $buttons[] = sprintf(
                            '<button type="button" class="btn btn-sm btn-outline-secondary js-fee-action" data-url="%s" data-action="waive" data-amount="%s">Waive</button>',
                            htmlspecialchars($feeUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
                            htmlspecialchars($remaining, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                        );
                    }

                    if ($buttons === []) {
                        return '<span class="text-secondary small">—</span>';
                    }

                    return '<div class="d-flex flex-wrap gap-1">' . implode('', $buttons) . '</div>';
                },
            ])
            ->createAdapter(ORMAdapter::class, [
                'entity' => Borrow::class,
                'query' => static function (QueryBuilder $qb) use ($filterUserId): void {
                    $qb->select('b, u, bk')
                        ->from(Borrow::class, 'b')
                        ->join('b.user', 'u')
                        ->join('b.book', 'bk')
                        ->orderBy('b.id', 'DESC');

                    if ($filterUserId !== null && $filterUserId > 0) {
                        $qb->andWhere('u.id = :userId')
                            ->setParameter('userId', $filterUserId);
                    }
                },
            ]);
    }
}
