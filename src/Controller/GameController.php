<?php

namespace App\Controller;

use App\Repository\GameRepository;
use App\Repository\GenreRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLAYER')]
class GameController extends AbstractController
{
    #[Route('/games', name: 'game_catalog')]
    public function index(GameRepository $games, GenreRepository $genres, Request $request): Response
    {
        $genreId = $request->query->getInt('genre') ?: null;

        return $this->render('game/catalog.html.twig', [
            'games' => $games->findForCatalog($genreId),
            'genres' => $genres->findAll(),
            'currentGenre' => $genreId,
        ]);
    }
}
