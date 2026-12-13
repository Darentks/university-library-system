<?php

declare(strict_types=1);

namespace App\Application\Admin\User;

use App\Entity\User;
use App\Security\Voter\UserManagementVoter;
use Omines\DataTablesBundle\DataTableFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/users')]
final class UserController extends AbstractController
{
    #[Route('', name: 'app_admin_users')]
    #[IsGranted(UserManagementVoter::USER_LIST)]
    public function index(
        Request $request,
        DataTableFactory $dataTableFactory,
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)] UserTableFilters $filters = new UserTableFilters(),
    ): Response {
        $table = $dataTableFactory->createFromType(UserTableType::class, ['filters' => $filters])
            ->handleRequest($request);

        if ($table->isCallback()) {
            return $table->getResponse();
        }

        return $this->render('admin/users.html.twig', [
            'datatable' => $table,
            'filters' => $filters,
            'roleChoices' => $this->roleChoices(),
        ]);
    }

    #[Route('/{id<\d+>}', name: 'app_admin_user_view', methods: ['GET'])]
    #[IsGranted(UserManagementVoter::USER_VIEW, subject: 'user', statusCode: Response::HTTP_NOT_FOUND)]
    public function view(User $user): Response
    {
        return $this->render('admin/user.html.twig', ['user' => $user]);
    }

    /** @return array<string, string> */
    private function roleChoices(): array
    {
        return UserManagementVoter::visibleRoleChoices($this->isGranted(UserManagementVoter::USER_ADMIN));
    }
}
