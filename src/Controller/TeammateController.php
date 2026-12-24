<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\TeammateService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLAYER')]
class TeammateController extends AbstractController
{
    private const LIMIT = 20;

    #[Route('/teammates', name: 'teammate_list', methods: ['GET'])]
    public function index(TeammateService $teammates, #[CurrentUser] User $user): Response
    {
        return $this->render('teammate/list.html.twig', ['matches' => $teammates->recommend($user, self::LIMIT)]);
    }
}
