<?php

declare(strict_types=1);

namespace App\Application\Admin\Edition;

use App\Entity\Book\Edition;
use App\Entity\Book\Identifier;
use Doctrine\ORM\QueryBuilder;
use Omines\DataTablesBundle\Adapter\Doctrine\FetchJoinORMAdapter;
use Omines\DataTablesBundle\Adapter\Doctrine\ORM\SearchCriteriaProvider;
use Omines\DataTablesBundle\Column\DateTimeColumn;
use Omines\DataTablesBundle\Column\NumberColumn;
use Omines\DataTablesBundle\Column\TextColumn;
use Omines\DataTablesBundle\DataTable;
use Omines\DataTablesBundle\DataTableTypeInterface;
use Override;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * @api
 */
final readonly class EditionTableType implements DataTableTypeInterface
{
    public function __construct(
        private UrlGeneratorInterface $urlGenerator,
    )
    {
    }

    public function GenerateLink(int $value): string
    {
        $href = $this->urlGenerator->generate('app_admin_edition', ['id' => $value]);

        return "<a class='stretched-link facility-admin-id' href='$href'>#$value</a>";
    }

    #[Override]
    public function configure(DataTable $dataTable, array $options): void
    {
        $dataTable
            ->add('id', TextColumn::class, ['label' => 'ID', 'render' => [$this, 'GenerateLink']])
            ->add('name', TextColumn::class, ['label' => 'Edition', 'field' => 'alias.name', 'render' => static function (string $value, Edition $context): string {
                if (null !== $context->disambiguation && '' !== $context->disambiguation) {
                    return $value.' <span class="fw-normal fg-2">('.htmlspecialchars($context->disambiguation).')</span>';
                }
                return $value;
            }])
            ->add('authors', TextColumn::class, ['label' => 'Authors', 'field' => 'credit.name', 'render' => static function (string $_, Edition $context): string {
                return htmlspecialchars($context->authorCreditSet->getCreditString()) ?: '—';
            }])
            ->add('isbn', TextColumn::class, ['label' => 'ISBN-13', 'field' => 'identifier.value', 'render' => static function (string $_, Edition $context): string {
                $isbns = $context->identifierSet?->identifiers
                    ->filter(static fn (Identifier $id): bool => 'ISBN-13' === $id->type->label)
                    ->map(static fn (Identifier $id): string => $id->value)->toArray() ?? [];

                return htmlspecialchars(implode(', ', $isbns)) ?: '—';
            }])
            ->add('format', TextColumn::class, ['label' => 'Format', 'field' => 'format.label', 'globalSearchable' => false])
            ->add('pages', NumberColumn::class, ['label' => 'Pages', 'globalSearchable' => false])
            ->add('status', TextColumn::class, ['label' => 'Status', 'field' => 'status.label', 'globalSearchable' => false])
            ->add('updatedAt', DateTimeColumn::class, ['label' => 'Updated', 'format' => 'd M Y, H:i:s', 'globalSearchable' => false])
            ->add('createdAt', DateTimeColumn::class, ['label' => 'Added', 'format' => 'd M Y, H:i:s', 'globalSearchable' => false])
            ->createAdapter(FetchJoinORMAdapter::class, [
                'entity' => Edition::class,
                'simple_total_query' => false,
                'query' => [
                    function (QueryBuilder $builder) {
                        $builder
                            ->select('edition', 'format', 'status', 'aliasSet', 'primary', 'alias', 'authorCreditSet', 'credit', 'identifierSet', 'identifier', 'identifierType')
                            ->from(Edition::class, 'edition')
                            ->leftJoin('edition.format', 'format')
                            ->leftJoin('edition.status', 'status')
                            ->join('edition.aliasSet', 'aliasSet')
                            ->join('aliasSet.primary', 'primary')
                            ->join('primary.alias', 'alias')
                            ->join('edition.authorCreditSet', 'authorCreditSet')
                            ->leftJoin('authorCreditSet.credits', 'credit')
                            ->leftJoin('edition.identifierSet', 'identifierSet')
                            ->leftJoin('identifierSet.identifiers', 'identifier')
                            ->leftJoin('identifier.type', 'identifierType')
                            ->where('edition.deletedAt IS NULL');
                    },
                ],
                'criteria' => [new SearchCriteriaProvider()],
            ]);
    }
}
