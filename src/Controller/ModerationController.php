<?php

namespace App\Controller;

use App\Entity\Review;
use App\Repository\ReviewRepository;
use App\Security\Voter\ReviewVoter;
use App\Service\RatingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/moderation')]
class ModerationController extends AbstractController
{
    use CsrfGuardTrait;

    #[Route('/reviews', name: 'moderation_reviews_index')]
    public function index(ReviewRepository $reviewRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_MODERATOR');

        return $this->render('moderation/base.html.twig', [
            'reviews' => $reviewRepo->findBy(['status' => Review::STATUS_PENDING], ['id' => 'ASC']),
        ]);
    }

    #[Route('/reviews/{id}/approve', name: 'moderation_review_approve', methods: ['POST'])]
    public function approve(Review $review, Request $request, EntityManagerInterface $em, RatingService $ratingService): Response
    {
        if (!$this->moderate($review, Review::STATUS_APPROVED, $request, $em)) {
            return $this->redirectToRoute('moderation_reviews_index');
        }
        $ratingService->recalcUserRating($review->getTarget());

        $this->addFlash('success', 'Відгук схвалено, рейтинг гравця оновлено!');
        return $this->redirectToRoute('moderation_reviews_index');
    }

    #[Route('/reviews/{id}/reject', name: 'moderation_review_reject', methods: ['POST'])]
    public function reject(Review $review, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->moderate($review, Review::STATUS_REJECTED, $request, $em)) {
            $this->addFlash('success', 'Відгук відхилено.');
        }

        return $this->redirectToRoute('moderation_reviews_index');
    }

    private function moderate(Review $review, string $status, Request $request, EntityManagerInterface $em): bool
    {
        $this->denyAccessUnlessGranted('ROLE_MODERATOR');
        $this->denyAccessUnlessGranted(ReviewVoter::MODERATE, $review);
        $this->requireCsrfToken($request, 'moderation');

        if ($review->getStatus() !== Review::STATUS_PENDING) {
            $this->addFlash('error', 'Рішення щодо цього відгуку вже ухвалено.');

            return false;
        }

        $review->setStatus($status);
        $review->setModeratedBy($this->getUser());
        $review->setModeratedAt(new \DateTimeImmutable());
        $em->flush();

        return true;
    }
}
