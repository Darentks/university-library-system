<?php

declare(strict_types=1);

namespace App\Application\Admin\User;

use App\Entity\User;
use Doctrine\ORM\QueryBuilder;
use Omines\DataTablesBundle\Adapter\Doctrine\ORM\SearchCriteriaProvider;
use Omines\DataTablesBundle\Adapter\Doctrine\ORMAdapter;
use Omines\DataTablesBundle\Column\BoolColumn;
use Omines\DataTablesBundle\Column\DateTimeColumn;
use Omines\DataTablesBundle\Column\TextColumn;
use Omines\DataTablesBundle\DataTable;
use Omines\DataTablesBundle\DataTableTypeInterface;
use Override;

final readonly class UserTableType implements DataTableTypeInterface
{
    #[Override]
    public function configure(DataTable $dataTable, array $options): void
    {
        $dataTable
            ->add('id', TextColumn::class, ['label' => 'ID'])
            ->add('username', TextColumn::class, ['label' => 'Username'])
            ->add('email', TextColumn::class, ['label' => 'Email'])
            ->add('emailVerified', BoolColumn::class, [
                'label' => 'Email verified',
                'trueValue' => 'Verified',
                'falseValue' => 'Unverified',
            ])
            ->add('roles', TextColumn::class, [
                'label' => 'Roles',
                'field' => null,
                'searchable' => false,
                'orderable' => false,
                'data' => static function (User $user): string {
                    return implode(', ', $user->getRoles());
                },
            ])
            ->add('createdAt', DateTimeColumn::class, [
                'label' => 'Created at',
                'format' => 'Y-m-d H:i:s',
                'globalSearchable' => false,
            ])
            ->createAdapter(ORMAdapter::class, [
                'entity' => User::class,
                'query' => [
                    static function (QueryBuilder $builder): void {
                        $builder
                            ->select('user')
                            ->from(User::class, 'user');
                    },
                    new SearchCriteriaProvider(),
                ],
            ]);
    }
}
