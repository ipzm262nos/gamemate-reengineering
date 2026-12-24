<?php

namespace App\Controller;

use App\Entity\User;
use App\Exception\DomainRuleException;
use App\Form\Data\ReviewData;
use App\Form\ReviewType;
use App\Service\ReviewService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLAYER')]
class ReviewController extends AbstractController
{
    #[Route('/user/{id}/review', name: 'user_review_add', methods: ['POST'])]
    public function add(User $user, Request $request, ReviewService $reviews, #[CurrentUser] User $author): Response
    {
        $data = new ReviewData();
        $form = $this->createForm(ReviewType::class, $data)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $reviews->submit($author, $user, (int) $data->score, (string) $data->text);
                $this->addFlash('success', 'Дякуємо! Відгук надіслано на модерацію.');
            } catch (DomainRuleException $e) {
                $this->addFlash('error', $e->getMessage());
            }
        } else {
            foreach ($form->getErrors(deep: true) as $error) {
                $this->addFlash('error', $error->getMessage());
            }
        }

        return $this->redirectToRoute('user_profile_view', ['id' => $user->getId()]);
    }
}
