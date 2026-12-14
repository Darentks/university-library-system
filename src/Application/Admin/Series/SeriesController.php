<?php

declare(strict_types=1);

namespace App\Application\Admin\Series;

use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/series')]
final class SeriesController  extends AbstractController
{
    #[Route('', name: 'app_admin_seriess')]
    public function index(Request $request, DataTableFactory $dataTableFactory): Response
    {
        $table = $dataTableFactory->createFromType(SeriesTableType::class)
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/book/series/seriess.html.twig', ['datatable' => $table]);
    }

    #[Route('/{id}', name: 'app_admin_series')]
    public function details(): Response
    {
        return $this->render('admin/book/series/series.html.twig');
    }
}
