<?php

declare(strict_types=1);

namespace App\Application\Admin\User;

use App\Entity\User;
use App\Security\Voter\UserManagementVoter;
use Doctrine\ORM\QueryBuilder;
use Omines\DataTablesBundle\Adapter\Doctrine\ORM\SearchCriteriaProvider;
use Omines\DataTablesBundle\Adapter\Doctrine\ORMAdapter;
use Omines\DataTablesBundle\Column\BoolColumn;
use Omines\DataTablesBundle\Column\DateTimeColumn;
use Omines\DataTablesBundle\Column\TextColumn;
use Omines\DataTablesBundle\DataTable;
use Omines\DataTablesBundle\DataTableTypeInterface;
use Override;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final readonly class UserTableType implements DataTableTypeInterface
{
    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    private function generateLink(string $value): string
    {
        $href = $this->urlGenerator->generate('app_admin_user_view', ['id' => $value]);

        return "<a class='stretched-link theme-inverse underline-opacity-20 hover:underline-opacity-100' href='$href'>#$value</a>";
    }

    #[Override]
    public function configure(DataTable $dataTable, array $options): void
    {
        $filters = $options['filters'] ?? new UserTableFilters();

        $dataTable
            ->add('id', TextColumn::class, ['label' => 'ID', 'render' => $this->generateLink(...)])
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
            ->add('status', TextColumn::class, [
                'label' => 'Status',
                'field' => 'user.deletedAt',
                'searchable' => false,
                'orderable' => false,
                'data' => static fn (User $user): string => $user->getDeletedAt() === null ? 'Active' : 'Deleted',
            ])
            ->createAdapter(ORMAdapter::class, [
                'entity' => User::class,
                'query' => [
                    function (QueryBuilder $builder): void {
                        $builder
                            ->select('user')
                            ->from(User::class, 'user');

                        // Scope the base query so search, pagination and counts use the same rows.
                        if (!$this->security->isGranted(UserManagementVoter::USER_ADMIN)) {
                            $adminRole = $builder->createNamedParameter(json_encode(User::ROLE_ADMIN, JSON_THROW_ON_ERROR));
                            $builder->andWhere("JSON_CONTAINS(user.roles, $adminRole) = 0");
                        }
                    },
                ],
                'criteria' => [
                    static function (QueryBuilder $builder) use ($filters): void {
                        if ($filters->role !== '') {
                            $role = $builder->createNamedParameter(json_encode($filters->role, JSON_THROW_ON_ERROR));
                            $builder->andWhere("JSON_CONTAINS(user.roles, $role) = 1");
                        }

                        match ($filters->status) {
                            UserTableFilters::STATUS_DELETED => $builder->andWhere('user.deletedAt IS NOT NULL'),
                            UserTableFilters::STATUS_ACTIVE => $builder->andWhere('user.deletedAt IS NULL'),
                            default => null,
                        };
                    },
                    new SearchCriteriaProvider(),
                ],
            ]);
    }

}
