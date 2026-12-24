<?php

namespace App\Controller\Admin;

use App\Controller\CsrfGuardTrait;
use App\Entity\Game;
use App\Entity\GameRoom;
use App\Repository\GameRepository;
use App\Repository\GameRoomRepository;
use App\Repository\GenreRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/games')]
class GameAdminController extends AbstractController
{
    use CsrfGuardTrait;

    #[Route('', name: 'admin_game_index')]
    public function index(GameRepository $repo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');
        return $this->render('admin/game/base.html.twig', [
            'games' => $repo->findAll()
        ]);
    }

    #[Route('/new', name: 'admin_game_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em, GenreRepository $genreRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($request->isMethod('POST')) {
            $this->requireCsrfToken($request, 'admin_game');
            $game = (new Game())->setTitle($request->request->get('title'));

            // Обробка ManyToMany жанрів
            $genreIds = $request->request->all('genres');
            foreach ($genreIds as $id) {
                $genre = $genreRepo->find($id);
                if ($genre) $game->addGenre($genre);
            }

            $em->persist($game);
            $em->flush();

            $this->addFlash('success', 'Гра успішно додана!');
            return $this->redirectToRoute('admin_game_index');
        }

        return $this->render('admin/game/new.html.twig', [
            'genres' => $genreRepo->findAll()
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_game_edit', methods: ['GET', 'POST'])]
    public function edit(Game $game, Request $request, EntityManagerInterface $em, GenreRepository $genreRepo): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($request->isMethod('POST')) {
            $this->requireCsrfToken($request, 'admin_game');
            $game->setTitle($request->request->get('title'));

            foreach ($game->getGenres() as $genre) {
                $game->removeGenre($genre);
            }

            $genreIds = $request->request->all('genres');
            foreach ($genreIds as $id) {
                $genre = $genreRepo->find($id);
                if ($genre) $game->addGenre($genre);
            }

            $em->flush();
            $this->addFlash('success', 'Гру оновлено!');
            return $this->redirectToRoute('admin_game_index');
        }

        return $this->render('admin/game/edit.html.twig', [
            'game' => $game,
            'genres' => $genreRepo->findAll()
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_game_delete', methods: ['POST'])]
    public function delete(Request $request, Game $game, EntityManagerInterface $em, GameRoomRepository $rooms): Response
    {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        if ($this->isCsrfTokenValid('delete'.$game->getId(), $request->request->get('_token'))) {
            if ($rooms->count(['game' => $game, 'status' => GameRoom::STATUS_OPEN]) > 0) {
                $this->addFlash('error', 'Гру не можна видалити, поки для неї є відкриті кімнати.');
                return $this->redirectToRoute('admin_game_index');
            }

            $em->remove($game);
            $em->flush();
            $this->addFlash('success', 'Гру видалено!');
        }

        return $this->redirectToRoute('admin_game_index');
    }
}
