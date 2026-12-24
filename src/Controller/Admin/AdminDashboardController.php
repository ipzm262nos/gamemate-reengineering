<?php

namespace App\Controller\Admin;

use App\Controller\CsrfGuardTrait;
use App\Entity\GameRoom;
use App\Entity\Review;
use App\Entity\User;
use App\Repository\UserRepository;
use App\Repository\GameRepository;
use App\Repository\GameRoomRepository;
use App\Repository\ReviewRepository;
use App\Service\RatingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin')]
class AdminDashboardController extends AbstractController
{
    use CsrfGuardTrait;

    private const ASSIGNABLE_ROLES = ['ROLE_MODERATOR', 'ROLE_ADMIN'];

    #[Route('/dashboard', name: 'admin_dashboard')]
    public function index(
        UserRepository $userRepo,
        GameRepository $gameRepo,
        GameRoomRepository $roomRepo,
        ReviewRepository $reviewRepo
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('admin/dashboard.html.twig', [
            'stats' => [
                'total_users' => $userRepo->count([]),
                'active_rooms' => $roomRepo->count(['status' => GameRoom::STATUS_OPEN]),
                'total_games' => $gameRepo->count([]),
                'pending_reviews' => $reviewRepo->count(['status' => Review::STATUS_PENDING]),
                'blocked_users' => $userRepo->count(['blocked' => true]),
            ]
        ]);
    }


    #[Route('/users', name: 'admin_user_index')]
    public function users(UserRepository $userRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        return $this->render('admin/user/index.html.twig', [
            'users' => $userRepo->findAll()
        ]);
    }

    #[Route('/user/{id}/edit', name: 'admin_user_edit', methods: ['GET', 'POST'])]
    public function editUser(User $user, Request $request, EntityManagerInterface $em, UserRepository $userRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($request->isMethod('POST')) {
            $this->requireCsrfToken($request, 'admin_user');

            $namesake = $userRepo->findOneBy(['username' => $request->request->get('username', '')]);
            if ($namesake && $namesake !== $user) {
                $this->addFlash('error', 'Цей нікнейм вже зайнятий.');
                return $this->redirectToRoute('admin_user_edit', ['id' => $user->getId()]);
            }

            $roles = array_values(array_intersect(self::ASSIGNABLE_ROLES, $request->request->all('roles')));

            if (!in_array('ROLE_USER', $roles)) {
                $roles[] = 'ROLE_USER';
            }

            if (!in_array('ROLE_PLAYER', $roles)) {
                $roles[] = 'ROLE_PLAYER';
            }

            $user->setRoles($roles);
            $user->setBlocked($request->request->has('blocked'));

            if ($request->request->has('username')) {
                $user->setUsername($request->request->get('username'));
            }

            $em->flush();
            $this->addFlash('success', 'Користувача ' . $user->getUsername() . ' успішно оновлено.');
            return $this->redirectToRoute('admin_user_index');
        }

        return $this->render('admin/user/edit.html.twig', ['user' => $user]);
    }


    #[Route('/user/{id}/delete', name: 'admin_user_delete', methods: ['POST'])]
    public function deleteUser(
        Request $request,
        User $user,
        EntityManagerInterface $em,
        UserRepository $userRepo,
        RatingService $ratingService
    ): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($this->isCsrfTokenValid('delete_user'.$user->getId(), $request->request->get('_token'))) {
            // Кімнати, повідомлення й відгуки видаляє база (ON DELETE CASCADE), рейтинги треба перерахувати
            $ratedPlayers = $userRepo->findRatedBy($user);
            $em->remove($user);
            $em->flush();
            foreach ($ratedPlayers as $player) {
                $ratingService->recalcUserRating($player);
            }
            $this->addFlash('success', 'Користувача видалено.');
        }

        return $this->redirectToRoute('admin_user_index');
    }
}
