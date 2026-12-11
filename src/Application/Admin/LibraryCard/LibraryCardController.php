<?php

declare(strict_types=1);

namespace App\Application\Admin\LibraryCard;

use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/user')]
final class LibraryCardController  extends AbstractController
{
    #[Route('', name: 'app_admin_librarycards')]
    public function index(Request $request, DataTableFactory $dataTableFactory): Response
    {
        $table = $dataTableFactory->createFromType(LibraryCardTableType::class)
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/librarycards.html.twig', ['datatable' => $table]);
    }

    #[Route('/{id}', name: 'app_admin_librarycard')]
    public function details(): Response
    {
        return $this->render('admin/librarycard.html.twig');
    }
}
