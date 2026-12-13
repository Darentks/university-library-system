<?php

declare(strict_types=1);

namespace App\Application\Admin\FacilityType;

use App\Security\Voter\UserManagementVoter;
use App\Entity\FacilityType;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/facility-type', requirements: ['id' => '\d+'])]
#[IsGranted(UserManagementVoter::ADMIN_AREA_ACCESS)]
class FacilityTypeController extends AbstractController
{
    #[Route('', name: 'app_admin_facilityType_index', methods: ['GET'])]
    public function index(Request $request, DataTableFactory $dataTableFactory): Response
    {
        $table = $dataTableFactory->createFromType(FacilityTypeTableType::class)
            ->setName('facility_types_datatables')
            ->setPersistState('session')
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/facility/types.html.twig', ['datatable' => $table]);
    }

    #[Route('/create', name: 'app_admin_facilityType_create', methods: ['GET', 'POST'])]
    public function create(Request $request, EntityManagerInterface $em): Response
    {
        $facilityType = new FacilityType();
        $form = $this->createForm(FacilityTypeFormType::class, $facilityType, [
             'action' => $this->generateUrl('app_admin_facilityType_create'),
        ]);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($facilityType);
            $em->flush();

            $this->addFlash('facility_type_success', 'Facility type created.');

            return $this->redirectToRoute('app_admin_facilityType_index', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/facility/type_form.html.twig', [
            'form' => $form,
            'editing' => false,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_admin_facilityType_edit', methods: ['GET', 'POST'])]
    public function edit(FacilityType $facilityType, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(FacilityTypeFormType::class, $facilityType, [
            'action' => $this->generateUrl('app_admin_facilityType_edit', ['id' => $facilityType->id]),
        ]);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('facility_type_success', 'Facility type updated.');

            return $this->redirectToRoute('app_admin_facilityType_index', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/facility/type_form.html.twig', [
            'form' => $form,
            'editing' => true,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_admin_facilityType_delete', methods: ['GET', 'POST'])]
    public function delete(FacilityType $facilityType, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createFormBuilder(null, [
            'action' => $this->generateUrl('app_admin_facilityType_delete', ['id' => $facilityType->id]),
            'csrf_token_id' => 'delete_facility_type_' . $facilityType->id,
        ])->getForm();
        $form->handleRequest($request);

        // Check all foreign-key references, including facilities that were soft-deleted.
        $inUse = $facilityType->facilities->count() > 0;

        if ($form->isSubmitted() && $form->isValid()) {
            if ($inUse) {
                $form->addError(new FormError('A facility still uses this type.'));
            } else {
                try {
                    $em->remove($facilityType);
                    $em->flush();
                    $this->addFlash('facility_type_success', 'Facility type deleted.');

                    return $this->redirectToRoute('app_admin_facilityType_index', status: Response::HTTP_SEE_OTHER);
                } catch (ForeignKeyConstraintViolationException $e) {
                    $inUse = true;
                    $form->addError(new FormError('A facility still uses this type.'));
                }
            }
        }

        return $this->render('admin/facility/type_delete.html.twig', [
            'form' => $form,
            'facilityType' => $facilityType,
            'inUse' => $inUse,
        ]);
    }
}
