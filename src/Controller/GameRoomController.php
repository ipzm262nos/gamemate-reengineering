<?php

namespace App\Controller;

use App\Entity\Game;
use App\Entity\GameRoom;
use App\Entity\User;
use App\Exception\DomainRuleException;
use App\Form\Data\LobbyFilterData;
use App\Form\Data\RoomData;
use App\Form\LobbyFilterType;
use App\Form\RoomType;
use App\Repository\GameRepository;
use App\Repository\GameRoomRepository;
use App\Service\RoomService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLAYER')]
class GameRoomController extends AbstractController
{
    use CsrfGuardTrait;

    #[Route('/rooms', name: 'room_list')]
    public function list(Request $request, GameRoomRepository $rooms, #[CurrentUser] User $user): Response
    {
        $filter = $this->filterForm($request);

        return $this->render('room/list.html.twig', [
            'rooms' => $rooms->findForLobby($user, $filter->getData()),
            'filter' => $filter,
        ]);
    }

    #[Route('/api/rooms/data', name: 'api_rooms_data', methods: ['GET'])]
    public function roomsData(Request $request, GameRoomRepository $rooms, #[CurrentUser] User $user): JsonResponse
    {
        return new JsonResponse($rooms->findForLobby($user, $this->filterForm($request)->getData()));
    }

    #[Route('/rooms/create', name: 'room_create', methods: ['GET', 'POST'])]
    public function create(Request $request, RoomService $rooms, GameRepository $games, #[CurrentUser] User $user): Response
    {
        $data = new RoomData();
        // Посилання з каталогу одразу обирає гру
        $data->game = $games->find($request->query->getInt('game'));
        $form = $this->createForm(RoomType::class, $data)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid() && $data->game instanceof Game) {
            $room = $rooms->create($user, $data->game, (int) $data->maxPlayers, $data->skillLevel, $data->description);

            return $this->redirectToRoute('room_chat', ['id' => $room->getId()]);
        }

        return $this->render('room/create.html.twig', ['form' => $form]);
    }

    #[Route('/rooms/{id}/join', name: 'room_join', methods: ['POST'])]
    public function join(GameRoom $room, Request $request, RoomService $rooms, #[CurrentUser] User $user): Response
    {
        $this->requireCsrfToken($request, 'room');

        try {
            $rooms->join($room, $user);
        } catch (DomainRuleException $e) {
            $this->addFlash('error', $e->getMessage());

            return $this->redirectToRoute('room_list');
        }

        return $this->redirectToRoute('room_chat', ['id' => $room->getId()]);
    }

    #[Route('/rooms/{id}/leave', name: 'room_leave', methods: ['POST'])]
    public function leave(GameRoom $room, Request $request, RoomService $rooms, #[CurrentUser] User $user): Response
    {
        $this->requireCsrfToken($request, 'room');
        $rooms->leave($room, $user);

        return $this->redirectToRoute('room_list');
    }

    /** @return FormInterface<LobbyFilterData> */
    private function filterForm(Request $request): FormInterface
    {
        return $this->createForm(LobbyFilterType::class, new LobbyFilterData())->handleRequest($request);
    }
}
