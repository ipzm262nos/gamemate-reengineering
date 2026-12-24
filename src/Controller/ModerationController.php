<?php

namespace App\Controller;

use App\Entity\Review;
use App\Entity\User;
use App\Exception\DomainRuleException;
use App\Repository\ReviewRepository;
use App\Security\Voter\ReviewVoter;
use App\Service\ReviewService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/moderation')]
#[IsGranted('ROLE_MODERATOR')]
class ModerationController extends AbstractController
{
    use CsrfGuardTrait;

    #[Route('/reviews', name: 'moderation_reviews_index')]
    public function index(ReviewRepository $reviews): Response
    {
        return $this->render('moderation/base.html.twig', ['reviews' => $reviews->findPending()]);
    }

    #[Route('/reviews/{id}/{decision}', name: 'moderation_review_decide', requirements: ['decision' => 'approve|reject'], methods: ['POST'])]
    #[IsGranted(ReviewVoter::MODERATE, subject: 'review')]
    public function decide(Review $review, string $decision, Request $request, ReviewService $reviews, #[CurrentUser] User $moderator): Response
    {
        $this->requireCsrfToken($request, 'moderation');

        try {
            if ($decision === 'approve') {
                $reviews->approve($review, $moderator);
                $this->addFlash('success', 'Відгук схвалено, рейтинг гравця оновлено!');
            } else {
                $reviews->reject($review, $moderator);
                $this->addFlash('success', 'Відгук відхилено.');
            }
        } catch (DomainRuleException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('moderation_reviews_index');
    }
}
