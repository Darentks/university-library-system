<?php

declare(strict_types=1);

namespace App\Application\Admin\LibraryCard;

use App\Entity\User;
use Doctrine\ORM\QueryBuilder;
use Omines\DataTablesBundle\Adapter\Doctrine\ORM\SearchCriteriaProvider;
use Omines\DataTablesBundle\Adapter\Doctrine\ORMAdapter;
use Omines\DataTablesBundle\Column\DateTimeColumn;
use Omines\DataTablesBundle\Column\TextColumn;
use Omines\DataTablesBundle\DataTable;
use Omines\DataTablesBundle\DataTableTypeInterface;
use Override;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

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
                'field' => 'user.id',
                'className' => 'text-start',
                'render' => [$this, 'generateLink'],
            ])
            ->add('username', TextColumn::class, [
                'label' => 'Username',
                'field' => 'user.username',
            ])
            ->add('email', TextColumn::class, [
                'label' => 'Email',
                'field' => 'user.email',
            ])
            ->add('cardHolderName', TextColumn::class, [
                'label' => 'Card Holder Name',
                'field' => 'libraryCard.cardHolderName',
            ])
            ->add('latestExpiry', TextColumn::class, [
                'label' => 'Card expired at',
                'field' => null,
                'globalSearchable' => false,
                'render' => static function ($_value, User $user): string {
                    $latestExpiry = null;

                    foreach ($user->libraryCard->renewals as $renewal) {
                        if ($latestExpiry === null || $renewal->expiresAt > $latestExpiry) {
                            $latestExpiry = $renewal->expiresAt;
                        }
                    }

                    return $latestExpiry?->format('Y-m-d H:i:s') ?? 'No renewal';
                },
            ])
            ->add('createdAt', DateTimeColumn::class, [
                'label' => 'Card created at',
                'field' => 'libraryCard.createdAt',
                'format' => 'Y-m-d H:i:s',
                'globalSearchable' => false,
            ])
            ->createAdapter(ORMAdapter::class, [
                'entity' => User::class,
                'query' => [
                    static function (QueryBuilder $builder): void {
                        $builder
                            ->select('user', 'libraryCard')
                            ->from(User::class, 'user')
                            ->leftJoin('user.libraryCard', 'libraryCard')
                    },
                    new SearchCriteriaProvider(),
                ],
            ]);
    }
}
