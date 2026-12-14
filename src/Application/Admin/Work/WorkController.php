<?php

declare(strict_types=1);

namespace App\Application\Admin\Work;

use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/work')]
final class WorkController  extends AbstractController
{
    #[Route('', name: 'app_admin_works')]
    public function index(Request $request, DataTableFactory $dataTableFactory): Response
    {
        $table = $dataTableFactory->createFromType(WorkTableType::class)
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/book/works/works.html.twig', ['datatable' => $table]);
    }

    #[Route('/{id}', name: 'app_admin_work')]
    public function details(): Response
    {
        return $this->render('admin/book/works/work.html.twig');
    }
}
