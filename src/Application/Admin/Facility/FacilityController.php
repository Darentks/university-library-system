<?php

declare(strict_types=1);

namespace App\Application\Admin\Facility;

use App\Security\Voter\UserManagementVoter;
use App\Application\Admin\FacilityType\FacilityTypeTableType;
use App\Entity\Facility;
use DateTime;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/facility', requirements: ['id' => '\d+'])]
#[IsGranted(UserManagementVoter::ADMIN_AREA_ACCESS)]
class FacilityController extends AbstractController
{
    public function __construct(
        private readonly FacilityICalendarUtils $ical,
        private readonly ObjectMapperInterface  $mapper
    )
    {
    }

    #[Route('', name: 'app_admin_facility', methods: ['GET'])]
    public function index(Request $request, DataTableFactory $dataTableFactory): Response
    {
        $table = $dataTableFactory->createFromType(FacilityTypeTableType::class)
            ->setName('facility_types_datatables')
            ->setPersistState('session')
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        $table = $dataTableFactory->createFromType(FacilityTableType::class)
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/facility/index.html.twig', ['datatable' => $table]);
    }

    #[Route('/{id}', name: 'app_admin_facility_view', methods: ['GET'])]
    public function view(Facility $facility): Response
    {
        $this->checkNotDeleted($facility);

        return $this->render('admin/facility/view.html.twig', [
            'facility' => $facility,
            'schedule' => $this->ical->readICal($facility->iCalEvent),
        ]);
    }

    #[Route('/new', name: 'app_admin_facility_create', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        $dto = new CreateFacilityDto();
        $dto->weekStart = new DateTimeImmutable();
        $form = $this->createForm(CreateFacilityDto::class, $dto);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $facility = $this->mapper->map($dto, Facility::class);
            $facility->status = 'ACTIVE';
            $facility->iCalEvent = $this->ical->serializeICal($dto);

            $em->persist($facility);
            $em->flush();

            $this->addFlash('success', 'Facility created.');
            return $this->redirectToRoute('app_admin_facility', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/facility/new.html.twig', ['form' => $form, 'facility' => null]);
    }

    #[Route('/{id}/modify', name: 'app_admin_facility_modify', methods: ['GET', 'POST'])]
    public function edit(Facility $facility, Request $request, EntityManagerInterface $em): Response
    {
        $this->checkNotDeleted($facility);

        $dto = $this->ical->readICal($facility->iCalEvent);
        $this->mapper->map($facility, $dto);

        $dto->weekStart = new DateTimeImmutable('monday this week');
        $form = $this->createForm(CreateFacilityDto::class, $dto);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->mapper->map($dto, $facility);

            $updatedCalendar = $this->ical->serializeICal($dto);
            if (!$this->ical->sameHours($facility->iCalEvent, $updatedCalendar)) {
                $facility->iCalEvent = $this->ical->serializeICal($dto);
            }

            $em->flush();

            $this->addFlash('success', 'Facility updated.');
            return $this->redirectToRoute('app_admin_facility', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/facility/new.html.twig', ['form' => $form, 'facility' => $facility]);
    }

    #[Route('/{id}/delete', name: 'app_admin_facility_delete', methods: ['GET', 'POST'])]
    public function delete(Facility $facility, Request $request, EntityManagerInterface $em): Response
    {
        $this->checkNotDeleted($facility);

        $form = $this->createFormBuilder(null, ['csrf_token_id' => 'delete_facility_' . $facility->id])
            ->getForm();

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $facility->setDeletedAt(new DateTime());
            $em->flush();

            $this->addFlash('success', 'Facility deleted.');

            return $this->redirectToRoute('app_admin_facility', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/facility/delete.html.twig', ['facility' => $facility, 'form' => $form]);
    }

    private function checkNotDeleted(Facility $facility): void
    {
        if ($facility->isDeleted()) {
            throw $this->createNotFoundException('Facility not found.');
        }
    }
}
