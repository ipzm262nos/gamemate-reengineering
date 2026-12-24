<?php

namespace App\Controller;

use App\Entity\Profile;
use App\Entity\User;
use App\Form\Data\ProfileData;
use App\Form\ProfileType;
use App\Form\ReviewType;
use App\Repository\ReviewRepository;
use App\Repository\UserRepository;
use App\Service\ReviewPolicy;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLAYER')]
class ProfileController extends AbstractController
{
    public function __construct(
        private readonly ReviewRepository $reviews,
        private readonly ReviewPolicy $reviewPolicy,
    ) {}

    #[Route('/profile/{id}', name: 'user_profile_view', requirements: ['id' => Requirement::DIGITS], defaults: ['id' => null], methods: ['GET'])]
    public function view(?int $id, UserRepository $users, #[CurrentUser] User $viewer): Response
    {
        $user = $id === null ? $viewer : $users->find($id);
        if ($user === null) {
            throw $this->createNotFoundException('Користувача не знайдено');
        }

        return $this->page($user, $viewer, $user === $viewer ? $this->profileForm($user) : null);
    }

    #[Route('/profile', name: 'user_profile_save', methods: ['POST'])]
    public function save(Request $request, EntityManagerInterface $em, #[CurrentUser] User $user): Response
    {
        $data = ProfileData::fromUser($user);
        $form = $this->createForm(ProfileType::class, $data)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $profile = $user->getProfile() ?? (new Profile())->setUser($user);
            $data->applyTo($profile);
            $em->persist($profile);
            $em->flush();
            $this->addFlash('success', 'Профіль оновлено!');

            return $this->redirectToRoute('user_profile_view');
        }

        return $this->page($user, $user, $form);
    }

    /** @return FormInterface<ProfileData> */
    private function profileForm(User $user): FormInterface
    {
        return $this->createForm(ProfileType::class, ProfileData::fromUser($user));
    }

    /** @param FormInterface<ProfileData>|null $profileForm */
    private function page(User $user, User $viewer, ?FormInterface $profileForm): Response
    {
        $isOwner = $user === $viewer;
        $refusal = $isOwner ? null : $this->reviewPolicy->refusalReason($viewer, $user);

        return $this->render('profile/view.html.twig', [
            'user' => $user,
            'profile' => $user->getProfile(),
            'reviews' => $this->reviews->findForProfile($user, $isOwner || $this->isGranted('ROLE_MODERATOR')),
            'isOwner' => $isOwner,
            'form' => $profileForm,
            'reviewRefusal' => $refusal,
            'reviewForm' => $isOwner || $refusal ? null : $this->createForm(ReviewType::class),
        ]);
    }
}
