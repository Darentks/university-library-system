<?php

declare(strict_types=1);

namespace App\Application\Admin\Enquiry;

use App\Application\Enquiry\EnquiryReplyFormType;
use App\Application\User\Enquiry\EnquiryImageStorage;
use App\Entity\Enquiry;
use App\Entity\EnquiryReply;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/enquiries')]
final class EnquiryController extends AbstractController
{
    #[Route('', name: 'app_admin_enquiries', methods: ['GET'])]
    public function index(Request $request, DataTableFactory $dataTableFactory): Response
    {
        $table = $dataTableFactory->createFromType(EnquiryTableType::class)
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/enquiries.html.twig', ['datatable' => $table]);
    }

    #[Route('/{id}', name: 'app_admin_enquiry_show', requirements: ['id' => '\\d+'], methods: ['GET'])]
    public function show(#[MapEntity(id: 'id')] Enquiry $enquiry): Response
    {
        return $this->render('admin/enquiry_show.html.twig', [
            'enquiry' => $enquiry,
            'statusForm' => $this->createForm(EnquiryStatusFormType::class, $enquiry, [
                'csrf_token_id' => 'enquiry_status_' . $enquiry->id,
            ])->createView(),
            'replyForm' => $this->createForm(EnquiryReplyFormType::class, new EnquiryReply(), [
                'csrf_token_id' => 'enquiry_reply_' . $enquiry->id,
            ])->createView(),
        ]);
    }

    #[Route('/{id}/status', name: 'app_admin_enquiry_status', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function updateStatus(
        #[MapEntity(id: 'id')] Enquiry $enquiry,
        Request $request,
        EntityManagerInterface $entityManager,
    ): Response {
        $form = $this->createForm(EnquiryStatusFormType::class, $enquiry, [
            'csrf_token_id' => 'enquiry_status_' . $enquiry->id,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Enquiry status updated.');
        } else {
            $this->addFlash('warning', 'Choose a valid enquiry status.');
        }

        return $this->redirectToRoute('app_admin_enquiry_show', ['id' => $enquiry->id], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/reply', name: 'app_admin_enquiry_reply', requirements: ['id' => '\\d+'], methods: ['POST'])]
    public function reply(
        #[MapEntity(id: 'id')] Enquiry $enquiry,
        Request $request,
        EntityManagerInterface $entityManager,
        EnquiryImageStorage $imageStorage,
    ): Response {
        $author = $this->getUser();
        if (!$author instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $reply = new EnquiryReply();
        $form = $this->createForm(EnquiryReplyFormType::class, $reply, [
            'csrf_token_id' => 'enquiry_reply_' . $enquiry->id,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $image = $form->get('image')->getData();
            if ($image instanceof UploadedFile) {
                $reply->imageFilename = $imageStorage->store($image);
            }

            $reply->enquiry = $enquiry;
            $reply->author = $author;
            $enquiry->replies->add($reply);
            $entityManager->persist($reply);
            $entityManager->flush();

            $this->addFlash('success', 'Reply sent.');
        } else {
            $this->addFlash('warning', 'Enter a valid reply and image.');
        }

        return $this->redirectToRoute('app_admin_enquiry_show', ['id' => $enquiry->id], Response::HTTP_SEE_OTHER);
    }
}
