<?php

declare(strict_types=1);

namespace App\Application\Admin\Author;


use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/author')]
final class AuthorController  extends AbstractController
{
    #[Route('', name: 'app_admin_authors')]
    public function index(Request $request, DataTableFactory $dataTableFactory): Response
    {
        $table = $dataTableFactory->createFromType(AuthorTableType::class)
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/book/author/authors.html.twig', ['datatable' => $table]);
    }

    #[Route('/{id}', name: 'app_admin_author')]
    public function details(): Response
    {
        return $this->render('admin/book/author/author.html.twig');
    }
}
