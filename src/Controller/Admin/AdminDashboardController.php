<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Enum\ReviewStatus;
use App\Enum\RoomStatus;
use App\Form\Data\UserEditData;
use App\Form\UserEditType;
use App\Repository\GameRepository;
use App\Repository\GameRoomRepository;
use App\Repository\ReviewRepository;
use App\Repository\UserRepository;
use App\Service\AccountService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminDashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'admin_dashboard')]
    public function index(
        UserRepository $users,
        GameRepository $games,
        GameRoomRepository $rooms,
        ReviewRepository $reviews,
    ): Response {
        return $this->render('admin/dashboard.html.twig', [
            'stats' => [
                'total_users' => $users->count([]),
                'active_rooms' => $rooms->count(['status' => RoomStatus::Open]),
                'total_games' => $games->count([]),
                'pending_reviews' => $reviews->count(['status' => ReviewStatus::Pending]),
                'blocked_users' => $users->count(['blocked' => true]),
            ],
        ]);
    }

    #[Route('/users', name: 'admin_user_index')]
    public function users(UserRepository $users): Response
    {
        return $this->render('admin/user/index.html.twig', ['users' => $users->findAllWithProfiles()]);
    }

    #[Route('/user/{id}/edit', name: 'admin_user_edit', methods: ['GET', 'POST'])]
    public function editUser(User $user, Request $request, EntityManagerInterface $em): Response
    {
        $data = UserEditData::fromUser($user);
        $form = $this->createForm(UserEditType::class, $data)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data->applyTo($user);
            $em->flush();
            $this->addFlash('success', 'Користувача '.$user->getUsername().' успішно оновлено.');

            return $this->redirectToRoute('admin_user_index');
        }

        return $this->render('admin/user/edit.html.twig', ['user' => $user, 'form' => $form]);
    }

    #[Route('/user/{id}/delete', name: 'admin_user_delete', methods: ['POST'])]
    public function deleteUser(User $user, Request $request, AccountService $accounts): Response
    {
        if ($this->isCsrfTokenValid('delete_user'.$user->getId(), $request->request->getString('_token'))) {
            $accounts->delete($user);
            $this->addFlash('success', 'Користувача видалено.');
        }

        return $this->redirectToRoute('admin_user_index');
    }
}
