<?php

declare(strict_types=1);

namespace App\Application\Admin\Booking;

use App\Security\Voter\UserManagementVoter;
use App\Entity\Booking;
use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/booking', requirements: ['id' => '\d+'])]
#[IsGranted(UserManagementVoter::ADMIN_AREA_ACCESS)]
class BookingController extends AbstractController
{
    #[Route('', name: 'app_admin_bookings', methods: ['GET'])]
    public function index(Request $request, DataTableFactory $dataTableFactory): Response
    {
        $table = $dataTableFactory->createFromType(BookingTableType::class)
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/bookings.html.twig', ['datatable' => $table]);
    }

    #[Route('/{id}', name: 'app_admin_booking_view', methods: ['GET'])]
    public function view(Booking $booking): Response
    {
        return $this->render('admin/booking/view.html.twig', ['booking' => $booking]);
    }

    #[Route('/{id}/cancel', name: 'app_admin_booking_cancel', methods: ['GET', 'POST'])]
    public function cancel(Booking $booking, Request $request, BookingCancellationServices $cancellation): Response
    {
        if ($booking->isCancelled()) {
            return $this->redirectToRoute('app_admin_booking_view', ['id' => $booking->id], Response::HTTP_SEE_OTHER);
        }

        $form = $this->createFormBuilder(null, ['csrf_token_id' => 'cancel_booking_'.$booking->id])->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($cancellation->cancel($booking)) {
                $this->addFlash('booking_success', 'Booking cancelled.');
            }

            return $this->redirectToRoute('app_admin_bookings', status: Response::HTTP_SEE_OTHER);
        }

        return $this->render('admin/booking/cancel.html.twig', ['booking' => $booking, 'form' => $form]);
    }
}
