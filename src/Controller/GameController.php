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

        $genreId = $request->query->get('genre');

        if ($genreId) {
            $genre = $genreRepo->find($genreId);
            $games = $genre ? $gameRepo->createQueryBuilder('g')
                ->innerJoin('g.genres', 'genre')
                ->where('genre.id = :id')
                ->setParameter('id', $genreId)
                ->getQuery()
                ->getResult() : $gameRepo->findAll();
        } else {
            $games = $gameRepo->findAll();
        }

        return $this->render('game/catalog.html.twig', [
            'games' => $games,
            'genres' => $genreRepo->findAll(),
            'currentGenre' => $genreId
        ]);
    }
}
