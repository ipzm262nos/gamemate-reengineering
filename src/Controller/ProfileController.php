<?php

namespace App\Controller;

use App\Entity\Profile;
use App\Entity\User;
use App\Entity\Review;
use App\Repository\GameRepository;
use App\Repository\ReviewRepository;
use App\Repository\UserRepository;
use App\Service\ReviewPolicy;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProfileController extends AbstractController
{
    use CsrfGuardTrait;

    #[Route('/profile/{id}', name: 'user_profile_view', defaults: ['id' => null])]
    public function profile(
        ?int $id,
        Request $request,
        EntityManagerInterface $em,
        GameRepository $gameRepo,
        UserRepository $userRepo,
        ReviewRepository $reviewRepo,
        ReviewPolicy $reviewPolicy
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_PLAYER');

        $currentUser = $this->getUser();

        if ($id === null) {
            $user = $currentUser;
            $isOwner = true;
        } else {
            $user = $userRepo->find($id);
            if (!$user) {
                throw $this->createNotFoundException('Користувача не знайдено');
            }
            $isOwner = ($user === $currentUser);
        }

        $profile = $user->getProfile();
        $allGames = $gameRepo->findAll();

        $reviewStatuses = ($isOwner || $this->isGranted('ROLE_MODERATOR'))
            ? [Review::STATUS_APPROVED, Review::STATUS_PENDING]
            : [Review::STATUS_APPROVED];

        $reviews = $reviewRepo->findBy(
            ['target' => $user, 'status' => $reviewStatuses],
            ['id' => 'DESC']
        );

        if ($isOwner && $request->isMethod('POST') && $request->request->has('nickname')) {
            $this->requireCsrfToken($request, 'profile');
            if (!$profile) {
                $profile = (new Profile())->setUser($user);
                $em->persist($profile);
            }

            $profile->setNickname(trim($request->request->get('nickname')))
                ->setSkillLevel($request->request->get('skillLevel'))
                ->setBio(trim($request->request->get('bio', '')));

            $selectedGameIds = $request->request->all('favoriteGames');

            $profile->getFavoriteGames()->clear();
            if (!empty($selectedGameIds)) {
                $selectedGames = $gameRepo->findBy(['id' => $selectedGameIds]);
                foreach ($selectedGames as $game) {
                    $profile->addFavoriteGame($game);
                }
            }

            $em->flush();
            $this->addFlash('success', 'Профіль оновлено!');
            return $this->redirectToRoute('user_profile_view');
        }

        return $this->render('profile/view.html.twig', [
            'user' => $user,
            'profile' => $profile,
            'allGames' => $allGames,
            'reviews' => $reviews,
            'isOwner' => $isOwner,
            'reviewRefusal' => $isOwner ? null : $reviewPolicy->refusalReason($currentUser, $user),
        ]);
    }
}
