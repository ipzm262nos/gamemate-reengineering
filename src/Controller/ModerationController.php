<?php

namespace App\Controller;

use App\Entity\Review;
use App\Repository\ReviewRepository;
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

        $pendingReviews = $reviewRepo->findBy(['status' => Review::STATUS_PENDING], ['id' => 'ASC']);

        return $this->render('moderation/base.html.twig', [
            'reviews' => $pendingReviews
        ]);
    }
    /** @noinspection PhpParameterDefaultValueIsNotCompatible */
    #[Route('/reviews/{id}/approve', name: 'moderation_review_approve', methods: ['POST'])]
    public function approve(
        Review $review,
        EntityManagerInterface $em,
        \App\Service\RatingService $ratingService
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_MODERATOR');

        $review->setStatus(Review::STATUS_APPROVED);
        $review->setModeratedBy($this->getUser());
        $review->setModeratedAt(new \DateTimeImmutable());

        $em->flush();

        $ratingService->recalcUserRating($review->getTarget());

        $this->addFlash('success', 'Відгук схвалено, рейтинг гравця оновлено!');
        return $this->redirectToRoute('moderation_reviews_index');
    }

    #[Route('/reviews/{id}/reject', name: 'moderation_review_reject', methods: ['POST'])]
    public function reject(Review $review, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_MODERATOR');

        $review->setStatus(Review::STATUS_REJECTED);
        $review->setModeratedBy($this->getUser());
        $review->setModeratedAt(new \DateTimeImmutable());

        $em->flush();

        $this->addFlash('error', 'Відгук відхилено.');
        return $this->redirectToRoute('moderation_reviews_index');
    }
}
