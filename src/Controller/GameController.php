<?php

namespace App\Controller;

use App\Repository\GameRepository;
use App\Repository\GenreRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GameController extends AbstractController
{
    #[Route('/games', name: 'game_catalog')]
    public function index(GameRepository $gameRepo, GenreRepository $genreRepo, Request $request): Response
    {
        $this->denyAccessUnlessGranted('ROLE_PLAYER');

        $genreId = $request->query->getInt('genre');

        $games = $genreId
            ? $gameRepo->findByGenreId($genreId)
            : $gameRepo->findAll();

        return $this->render('game/catalog.html.twig', [
            'games' => $games,
            'genres' => $genreRepo->findAll(),
            'currentGenre' => $genreId ?: null,
        ]);
    }
}
