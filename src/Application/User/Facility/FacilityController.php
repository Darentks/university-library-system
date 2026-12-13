<?php

declare(strict_types=1);

namespace App\Application\User\Facility;

use App\Entity\Facility;
use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/facility', requirements: ['id' => '\d+'])]
final class FacilityController extends AbstractController
{
    #[Route('', name: 'app_facilities', methods: ['GET'])]
    public function index(Request $request, DataTableFactory $dataTableFactory): Response
    {
        $table = $dataTableFactory->createFromType(FacilityTableType::class)->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('user/facility/index.html.twig', ['datatable' => $table]);
    }

    #[Route('/{id}', name: 'app_facility_view', methods: ['GET'])]
    public function view(Facility $facility): Response
    {
        if ($facility->isDeleted() || $facility->status !== 'ACTIVE') {
            throw $this->createNotFoundException('Facility not found.');
        }

        return $this->render('user/facility/view.html.twig', ['facility' => $facility]);
    }


}
