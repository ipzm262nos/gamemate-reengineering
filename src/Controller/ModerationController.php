<?php

namespace App\Controller;

use App\Entity\Review;
use App\Repository\ReviewRepository;
use App\Service\RatingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/moderation')]
class ModerationController extends AbstractController
{
    #[Route('/reviews', name: 'moderation_reviews_index')]
    public function index(ReviewRepository $reviewRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_MODERATOR');

        return $this->render('moderation/base.html.twig', [
            'reviews' => $reviewRepo->findBy(['status' => Review::STATUS_PENDING], ['id' => 'ASC']),
        ]);
    }

    #[Route('/reviews/{id}/approve', name: 'moderation_review_approve', methods: ['POST'])]
    public function approve(Review $review, EntityManagerInterface $em, RatingService $ratingService): Response
    {
        $this->moderate($review, Review::STATUS_APPROVED, $em);
        $ratingService->recalcUserRating($review->getTarget());

        $this->addFlash('success', 'Відгук схвалено, рейтинг гравця оновлено!');
        return $this->redirectToRoute('moderation_reviews_index');
    }

    #[Route('/reviews/{id}/reject', name: 'moderation_review_reject', methods: ['POST'])]
    public function reject(Review $review, EntityManagerInterface $em): Response
    {
        $this->moderate($review, Review::STATUS_REJECTED, $em);

        $this->addFlash('error', 'Відгук відхилено.');
        return $this->redirectToRoute('moderation_reviews_index');
    }

    private function moderate(Review $review, string $status, EntityManagerInterface $em): void
    {
        $this->denyAccessUnlessGranted('ROLE_MODERATOR');

        $review->setStatus($status);
        $review->setModeratedBy($this->getUser());
        $review->setModeratedAt(new \DateTimeImmutable());
        $em->flush();
    }
}
