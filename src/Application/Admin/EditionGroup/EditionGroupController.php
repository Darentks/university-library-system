<?php

declare(strict_types=1);

namespace App\Application\Admin\EditionGroup;

use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/edition-group')]
final class EditionGroupController  extends AbstractController
{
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

    #[Route('/{id}', name: 'app_admin_edition_group')]
    public function details(): Response
    {
        return $this->render('admin/book/edition_group/edition_group.html.twig');
    }
}
