<?php

declare(strict_types=1);

namespace App\Application\Admin\EditionGroup;

use App\Application\Select2\Select2Choice;
use App\Application\Select2\Select2Query;
use App\Entity\Book\Alias\AliasSet;
use App\Entity\Book\Author\AuthorCreditSet;
use App\Entity\Book\Edition\EditionGroup;
use App\Security\Voter\UserManagementVoter;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\Serialize;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/edition-group')]
#[IsGranted(UserManagementVoter::ADMIN_AREA_ACCESS)]
final class EditionGroupController extends AbstractController
{
    #[Route('/select2-choices', name: 'app_admin_edition_group_select2_choices', methods: ['GET'], format: 'json')]
    #[Serialize]
    public function getSelect2Choices(
        EntityManagerInterface $em,
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)] Select2Query $query = new Select2Query(),
    ): Select2Choice {
        $term = trim($query->q);

        $matches = $em->createQueryBuilder()
            ->select('entry.id AS id', 'alias.name AS text')
            ->from(EditionGroup::class, 'entry')
            ->join('entry.aliasSet', 'aliases')
            ->join('aliases.primary', 'primaryAlias')
            ->join('primaryAlias.alias', 'alias')
            ->where('entry.deletedAt IS NULL')
            ->andWhere("alias.name LIKE :term ESCAPE '!'")
            ->setParameter('term', '%'.strtr($term, ['!' => '!!', '%' => '!%', '_' => '!_']).'%', Types::STRING)
            ->orderBy('alias.name', 'ASC')
            ->addOrderBy('entry.id', 'ASC')
            ->setFirstResult(($query->page - 1) * Select2Choice::PAGE_SIZE)
            ->setMaxResults(Select2Choice::PAGE_SIZE + 1)
            ->getQuery()
            ->getArrayResult();

        return Select2Choice::fromPage($matches);
    }

    #[Route('/create', name: 'app_admin_edition_group_create', methods: ['POST'], format: 'json')]
    public function create(Request $request, FormFactoryInterface $forms, EntityManagerInterface $em): JsonResponse
    {
        $entry = new EditionGroup();
        $entry->aliasSet = AliasSet::withPrimaryName('');
        $form = $forms->createNamed('form', EditionGroupEditDto::class, $entry)->handleRequest($request);
        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->json([
                'error' => 'Check the submitted fields and try again. If the problem persists, reload the page.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $entry->authorCreditSet = new AuthorCreditSet();
        $entry->authorCreditSet->beginPhrase = '';
        $em->persist($entry);
        $em->flush();

        return $this->json(['id' => $entry->id, 'label' => $entry->aliasSet->getPrimaryAlias()->name], Response::HTTP_CREATED);
    }

    #[Route('', name: 'app_admin_edition_groups')]
    public function index(Request $request, DataTableFactory $dataTableFactory): Response
    {
        $table = $dataTableFactory->createFromType(EditionGroupTableType::class)
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/book/edition_group/edition_groups.html.twig', ['datatable' => $table]);
    }

    #[Route('/{id}', name: 'app_admin_edition_group', requirements: ['id' => '\d+'])]
    public function details(): Response
    {
        return $this->render('admin/book/edition_group/edition_group.html.twig');
    }
}
