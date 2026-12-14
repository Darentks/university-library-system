<?php

declare(strict_types=1);

namespace App\Application\Admin\Publisher;

use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/publisher')]
final class PublisherController  extends AbstractController
{
    #[Route('', name: 'app_admin_publishers')]
    public function index(Request $request, DataTableFactory $dataTableFactory): Response
    {
        $table = $dataTableFactory->createFromType(PublisherTableType::class)
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/book/publisher/publishers.html.twig', ['datatable' => $table]);
    }

    #[Route('/{id}', name: 'app_admin_publisher')]
    public function details(): Response
    {
        return $this->render('admin/book/publisher/publisher.html.twig');
    }
}
