<?php

declare(strict_types=1);

namespace App\Application\User\Facility;

use App\Entity\Facility;
use Doctrine\ORM\QueryBuilder;
use Omines\DataTablesBundle\Adapter\Doctrine\ORM\SearchCriteriaProvider;
use Omines\DataTablesBundle\Adapter\Doctrine\ORMAdapter;
use Omines\DataTablesBundle\Column\TextColumn;
use Omines\DataTablesBundle\DataTable;
use Omines\DataTablesBundle\DataTableTypeInterface;
use Override;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class FacilityTableType implements DataTableTypeInterface
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    private function GenerateLink(string $name, Facility $facility): string
    {
        $href = $this->urlGenerator->generate('app_facility_view', ['id' => $facility->id]);

        return "<a class='stretched-link theme-inverse underline-opacity-20 hover:underline-opacity-100' href='$href'>$name</a>";
    }

    #[Override]
    public function configure(DataTable $dataTable, array $options): void
    {
        $dataTable
            ->add('name', TextColumn::class, [
                'label' => 'Name',
                'render' => $this->GenerateLink(...),
            ])
            ->add('facilityType', TextColumn::class, [
                'label' => 'Type',
                'field' => 'facilityType.name',
            ])
            ->add('capacity', TextColumn::class, [
                'label' => 'Capacity',
                'globalSearchable' => false,
            ])
            ->createAdapter(ORMAdapter::class, [
                'entity' => Facility::class,
                'query' => [
                    static function (QueryBuilder $builder): void {
                        $builder
                            ->select('facility', 'facilityType')
                            ->from(Facility::class, 'facility')
                            ->join('facility.type', 'facilityType')
                            ->andWhere('facility.deletedAt IS NULL')
                            ->andWhere('facility.status = :status')
                            ->setParameter('status', 'ACTIVE');
                    },
                    new SearchCriteriaProvider(),
                ],
            ]);
    }
}
