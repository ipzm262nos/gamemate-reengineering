<?php

namespace App\Controller\Admin;

use App\Entity\Game;
use App\Enum\RoomStatus;
use App\Form\GameType;
use App\Repository\GameRepository;
use App\Repository\GameRoomRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/games')]
#[IsGranted('ROLE_ADMIN')]
class GameAdminController extends AbstractController
{
    #[Route('', name: 'admin_game_index')]
    public function index(GameRepository $games): Response
    {
        return $this->render('admin/game/base.html.twig', ['games' => $games->findForCatalog()]);
    }

    #[Route('/new', name: 'admin_game_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        return $this->form(new Game(), 'admin/game/new.html.twig', 'Гра успішно додана!', $request, $em);
    }

    #[Route('/{id}/edit', name: 'admin_game_edit', methods: ['GET', 'POST'])]
    public function edit(Game $game, Request $request, EntityManagerInterface $em): Response
    {
        return $this->form($game, 'admin/game/edit.html.twig', 'Гру оновлено!', $request, $em);
    }

    #[Route('/{id}/delete', name: 'admin_game_delete', methods: ['POST'])]
    public function delete(Request $request, Game $game, EntityManagerInterface $em, GameRoomRepository $rooms): Response
    {
        if (!$this->isCsrfTokenValid('delete'.$game->getId(), $request->request->getString('_token'))) {
            return $this->redirectToRoute('admin_game_index');
        }

        if ($rooms->count(['game' => $game, 'status' => RoomStatus::Open]) > 0) {
            $this->addFlash('error', 'Гру не можна видалити, поки для неї є відкриті кімнати.');

            return $this->redirectToRoute('admin_game_index');
        }

        $em->remove($game);
        $em->flush();
        $this->addFlash('success', 'Гру видалено!');

        return $this->redirectToRoute('admin_game_index');
    }

    private function form(Game $game, string $template, string $success, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(GameType::class, $game)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($game);
            $em->flush();
            $this->addFlash('success', $success);

            return $this->redirectToRoute('admin_game_index');
        }

        return $this->render($template, ['form' => $form, 'game' => $game]);
    }
}
