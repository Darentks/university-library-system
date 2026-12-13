<?php

declare(strict_types=1);

namespace App\Application\User\Booking;

use App\Entity\Booking;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\QueryBuilder;
use InvalidArgumentException;
use Omines\DataTablesBundle\Adapter\Doctrine\ORM\SearchCriteriaProvider;
use Omines\DataTablesBundle\Adapter\Doctrine\ORMAdapter;
use Omines\DataTablesBundle\Column\DateTimeColumn;
use Omines\DataTablesBundle\Column\TextColumn;
use Omines\DataTablesBundle\DataTable;
use Omines\DataTablesBundle\DataTableTypeInterface;
use Override;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class BookingTableType implements DataTableTypeInterface
{
    public function __construct(
        #[Autowire('%app.timezone%')] private string $timezone,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    #[Override]
    public function configure(DataTable $dataTable, array $options): void
    {
        $ownerId = $options['ownerId'] ?? null;
        if (!is_int($ownerId)) {
            throw new InvalidArgumentException('Booking history requires an owner ID.');
        }

        $dateOptions = [
            'format' => 'd M Y H:i',
            'viewTimezone' => $this->timezone,
            'globalSearchable' => false,
        ];
        $dataTable
            ->add('id', TextColumn::class, ['label' => 'Booking ID', 'render' => $this->GenerateLink(...)])
            ->add('name', TextColumn::class, ['label' => 'Facility', 'field' => 'facility.name'])
            ->add('startAt', DateTimeColumn::class, ['label' => 'Start time'] + $dateOptions)
            ->add('endAt', DateTimeColumn::class, ['label' => 'End time'] + $dateOptions)
            ->add('status', TextColumn::class, [
                'label' => 'Status',
                'data' => static fn (Booking $booking): string => $booking->getStatus()->label(),
            ])
            ->addOrderBy('startAt', DataTable::SORT_DESCENDING)
            ->createAdapter(ORMAdapter::class, [
                'entity' => Booking::class,
                'query' => [
                    static function (QueryBuilder $builder) use ($ownerId): void {
                        $builder
                            ->select('booking', 'facility')
                            ->from(Booking::class, 'booking')
                            ->join('booking.facility', 'facility')
                            ->where('booking.user = :ownerId')
                            ->setParameter('ownerId', $ownerId, Types::INTEGER);
                    },
                    new SearchCriteriaProvider(),
                ],
            ]);
    }

    private function GenerateLink(string $id): string
    {
        $href = $this->urlGenerator->generate('app_booking_view', ['id' => $id]);

        return "<a class='stretched-link theme-inverse underline-opacity-20 hover:underline-opacity-100' href='$href'>#$id</a>";
    }
}
