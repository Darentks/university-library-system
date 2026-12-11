<?php

declare(strict_types=1);

namespace App\Application\Admin\Facility;

use App\Entity\Facility;
use App\Repository\FacilityRepository;
use DateTime;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/facility', requirements: ['id' => '\d+'])]
#[IsGranted('ROLE_ADMIN')]
class FacilityController extends AbstractController
{
    public function __construct(private readonly FacilityRepository $facilities)
    {
    }

    #[Route('', name: 'app_admin_facility', methods: ['GET'])]
    public function index(Request $request, DataTableFactory $dataTableFactory): Response
    {
        $table = $dataTableFactory->createFromType(FacilityTableType::class)
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/facility/index.html.twig', ['datatable' => $table]);
    }

    #[Route('/{id}', name: 'app_admin_facility_view', methods: ['GET'])]
    public function view(int $id, FacilityCalendar $calendar): Response
    {
        $facility = $this->getListedFacility($id);

        return $this->render('admin/facility/view.html.twig', [
            'facility' => $facility,
            'schedule' => $calendar->read($facility->iCalEvent),
        ]);
    }

    #[Route('/new', name: 'app_admin_facility_create', methods: ['GET', 'POST'])]
    #[Route('/{id}/modify', name: 'app_admin_facility_modify', methods: ['GET', 'POST'])]
    public function form(Request $request, EntityManagerInterface $em, FacilityCalendar $calendar, ?int $id = null): Response
    {
        $facility = $id === null ? new Facility() : $this->getListedFacility($id);
        $storedCalendar = $facility->iCalEvent ?? '';
        $schedule = $calendar->read($storedCalendar);
        $dto = $schedule ?? new CreateFacilityDto();
        if ($id !== null) {
            $dto->name = $facility->name;
            $dto->capacity = $facility->capacity;
            $dto->type = $facility->type;
            $dto->description = $facility->description;
            $dto->weekStart ??= new DateTimeImmutable('monday this week');
        }
        $form = $this->createForm(CreateFacilityDto::class, $dto);
        if ($schedule === null) {
            foreach (['weekStart', 'repeatWeeks', 'operatingHours', 'excludedDates'] as $field) {
                $form->remove($field);
            }
        }
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $facility->name = $dto->name;
            $facility->capacity = $dto->capacity;
            $facility->type = $dto->type;
            $facility->description = $dto->description;
            if ($schedule !== null) {
                $updatedCalendar = $calendar->build($dto);
                if ($id === null || !$calendar->sameHours($storedCalendar, $updatedCalendar)) {
                    $facility->iCalEvent = $updatedCalendar;
                }
            }
            if ($id === null) {
                $facility->status = 'ACTIVE';
                $em->persist($facility);
            }
            $em->flush();
            $this->addFlash('success', $id === null ? 'Facility created.' : 'Facility updated.');

            return $this->redirectToRoute('app_admin_facility', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/facility/new.html.twig', ['form' => $form, 'facility' => $facility]);
    }

    #[Route('/{id}/delete', name: 'app_admin_facility_delete', methods: ['GET', 'POST'])]
    public function delete(int $id, Request $request, EntityManagerInterface $em): Response
    {
        $facility = $this->getListedFacility($id);
        $form = $this->createFormBuilder(null, ['csrf_token_id' => 'delete_facility_'.$id])->getForm();
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $facility->setDeletedAt(new DateTime());
            $em->flush();
            $this->addFlash('success', 'Facility deleted.');

            return $this->redirectToRoute('app_admin_facility', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/facility/delete.html.twig', ['facility' => $facility, 'form' => $form]);
    }

    private function getListedFacility(int $id): Facility
    {
        return $this->facilities->findListed($id) ?? throw $this->createNotFoundException('Facility not found.');
    }
}
