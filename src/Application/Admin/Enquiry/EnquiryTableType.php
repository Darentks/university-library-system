<?php

declare(strict_types=1);

namespace App\Application\Admin\Enquiry;

use App\Entity\Enquiry;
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
final readonly class EnquiryTableType implements DataTableTypeInterface
{
    public function __construct(private UrlGeneratorInterface $urlGenerator)
    {
    }

    public function GenerateLink(int $value): string
    {
        $href = htmlspecialchars(
            $this->urlGenerator->generate('app_admin_enquiry_show', ['id' => $value]),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8',
        );

        return "<a class='stretched-link theme-inverse underline-opacity-20 hover:underline-opacity-100' href='$href'>#$value</a>";
    }

    #[Override]
    public function configure(DataTable $dataTable, array $options): void
    {
        $dataTable
            ->add('id', TextColumn::class, [
                'label' => 'ID',
                'propertyPath' => 'id',
                'render' => [$this, 'generateLink'],
            ])
            ->add('subject', TextColumn::class, [
                'label' => 'Subject',
                'propertyPath' => 'subject',
                'field' => 'subject',
            ])
            ->add('category', TextColumn::class, [
                'label' => 'Category',
                'propertyPath' => 'category',
                'field' => 'category',
            ])
            ->add('status', TextColumn::class, [
                'label' => 'Status',
                'propertyPath' => 'status',
                'field' => 'status',
            ])
            ->add('member', TextColumn::class, [
                'label' => 'Member',
                'propertyPath' => 'user.username',
                'field' => 'user.username',
            ])
            ->add('submittedAt', DateTimeColumn::class, [
                'label' => 'Submitted at',
                'propertyPath' => 'submittedAt',
                'field' => 'submittedAt',
                'format' => 'Y-m-d H:i:s',
                'globalSearchable' => false,
            ])
            ->createAdapter(ORMAdapter::class, [
                'entity' => Enquiry::class,
                'query' => [
                    static function (QueryBuilder $builder): void {
                        $builder
                            ->select('enquiry', 'user')
                            ->from(Enquiry::class, 'enquiry')
                            ->join('enquiry.user', 'user');
                    },
                    new SearchCriteriaProvider(),
                ],
            ]);
    }
}
