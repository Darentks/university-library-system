<?php

declare(strict_types=1);

namespace App\Application\Admin\FacilityType;

use App\Entity\FacilityType;
use Doctrine\ORM\QueryBuilder;
use Omines\DataTablesBundle\Adapter\Doctrine\ORMAdapter;
use Omines\DataTablesBundle\Column\TextColumn;
use Omines\DataTablesBundle\Column\TwigColumn;
use Omines\DataTablesBundle\DataTable;
use Omines\DataTablesBundle\DataTableTypeInterface;
use Override;

final readonly class FacilityTypeTableType implements DataTableTypeInterface
{
    #[Override]
    public function configure(DataTable $dataTable, array $options): void
    {
        $dataTable
            ->add('id', TextColumn::class, [
                'label' => 'ID',
                'render' => static fn (string $id): string => '#'.$id,
            ])
            ->add('name', TextColumn::class, ['label' => 'Name'])
            ->add('description', TextColumn::class, [
                'label' => 'Description',
                'className' => 'text-wrap',
                'globalSearchable' => false,
            ])
            ->add('actions', TwigColumn::class, [
                'label' => 'Actions',
                'field' => 'facilityType.id',
                'template' => 'admin/components/_type_actions.html.twig',
                'orderable' => false,
                'searchable' => false,
                'globalSearchable' => false,
            ])
            ->createAdapter(ORMAdapter::class, [
                'entity' => FacilityType::class,
                'query' => [
                    static function (QueryBuilder $builder): void {
                        $builder
                            ->select('facilityType')
                            ->from(FacilityType::class, 'facilityType');
                    },
                ],
            ]);

    }
}
