<?php

declare(strict_types=1);

namespace App\Application\Admin\LibraryCard;

use App\Entity\User;
use App\Infrastructure\GroupedByORMAdapter;
use Doctrine\ORM\QueryBuilder;
use Omines\DataTablesBundle\Adapter\Doctrine\ORM\SearchCriteriaProvider;
use Omines\DataTablesBundle\Adapter\Doctrine\ORMAdapter;
use Omines\DataTablesBundle\Column\DateTimeColumn;
use Omines\DataTablesBundle\Column\TextColumn;
use Omines\DataTablesBundle\DataTable;
use Omines\DataTablesBundle\DataTableTypeInterface;
use Override;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * @api
 */
final readonly class LibraryCardTableType implements DataTableTypeInterface
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function generateLink(int $value): string
    {
        $href = $this->urlGenerator->generate(
            'app_admin_librarycard',
            ['id' => $value],
        );

        return "<a class='stretched-link theme-inverse underline-opacity-20 hover:underline-opacity-100' href='$href'>#$value</a>";
    }

    #[Override]
    public function configure(DataTable $dataTable, array $options): void
    {
        $dataTable
            ->add('id', TextColumn::class, [
                'label' => 'User ID',
                'propertyPath' => '[0].id',
                'className' => 'text-start',
                'render' => [$this, 'generateLink'],
            ])
            ->add('username', TextColumn::class, [
                'label' => 'Username',
                'propertyPath' => '[0].username',
            ])
            ->add('email', TextColumn::class, [
                'label' => 'Email',
                'propertyPath' => '[0].email',
            ])
            ->add('cardHolderName', TextColumn::class, [
                'label' => 'Card Holder Name',
                'propertyPath' => '[0].libraryCard.cardHolderName',
                'field' => 'libraryCard.cardHolderName',
            ])
            ->add('latestExpiry', DateTimeColumn::class, [
                'label' => 'Card expired at',
                'propertyPath' => '[latestExpiry]',
                'field' => null,
                'format' => 'Y-m-d H:i:s',
                'globalSearchable' => false,
            ])
            ->add('createdAt', DateTimeColumn::class, [
                'label' => 'Card created at',
                'propertyPath' => '[0].libraryCard.createdAt',
                'field' => 'libraryCard.createdAt',
                'format' => 'Y-m-d H:i:s',
                'globalSearchable' => false,
            ])
            ->createAdapter(GroupedByORMAdapter::class, [
                'entity' => User::class,
                'query' => [
                    static function (QueryBuilder $builder): void {
                        $builder
                            ->select('user', 'libraryCard', 'max(renewals.expiresAt) AS latestExpiry')
                            ->from(User::class, 'user')
                            ->leftJoin('user.libraryCard', 'libraryCard')
                            ->join('libraryCard.renewals', 'renewals')
                            ->groupBy('user', 'libraryCard');
                    },
                    new SearchCriteriaProvider(),
                ],
            ]);
    }
}
