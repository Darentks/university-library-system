<?php

declare(strict_types=1);

namespace App\Application\Admin\Edition;

use App\Application\Admin\Book\CatalogueDraft;
use App\Application\User\CatalogueCovers;
use App\Entity\Book\Edition;
use App\Entity\Book\Edition\EditionAuthorType;
use Doctrine\ORM\EntityManagerInterface;
use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/edition')]
final class EditionController extends AbstractController
{
    #[Route('', name: 'app_admin_editions')]
    public function index(Request $request, DataTableFactory $dataTableFactory): Response
    {
        $table = $dataTableFactory->createFromType(EditionTableType::class)
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/book/edition/editions.html.twig', ['datatable' => $table]);
    }

    #[Route('/new', name: 'app_admin_edition_new', methods: ['GET'])]
    public function draft(CatalogueDraft $draft, EntityManagerInterface $em): Response
    {
        return $this->render('admin/book/edition/edition_new.html.twig', [
            'entryForm' => $draft->entryForm(),
            'choices' => $draft->choices(),
            'roles' => $em->getRepository(EditionAuthorType::class)->findBy([], ['label' => 'ASC']),
        ]);
    }

    #[Route('/{id}', name: 'app_admin_edition', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function details(Edition $edition, CatalogueCovers $covers): Response
    {
        if ($edition->isDeleted() || null === $edition->id) {
            throw $this->createNotFoundException();
        }

        return $this->render('admin/book/edition/edition.html.twig', [
            'edition' => $edition,
            'cover' => $covers->forEditions([$edition->id])[$edition->id] ?? null,
        ]);
    }
}
