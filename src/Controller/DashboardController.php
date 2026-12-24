<?php

namespace App\Controller;

use App\Entity\User;
use App\Enum\RoomStatus;
use App\Form\Data\LobbyFilterData;
use App\Repository\GameRoomRepository;
use App\Repository\UserRepository;
use App\Service\TeammateService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLAYER')]
class DashboardController extends AbstractController
{
    private const PREVIEW = 3;

    #[Route('/', name: 'app_dashboard')]
    public function index(GameRoomRepository $rooms, UserRepository $users, TeammateService $teammates, #[CurrentUser] User $user): Response
    {
        $withFreeSeats = new LobbyFilterData();
        $withFreeSeats->free = true;

        return $this->render('dashboard/index.html.twig', [
            'myRooms' => $rooms->findForLobby($user, member: true),
            'freshRooms' => $rooms->findForLobby($user, $withFreeSeats, member: false, limit: self::PREVIEW),
            'matches' => $teammates->recommend($user, self::PREVIEW),
            'playersTotal' => $users->count(['blocked' => false]),
            'openRoomsTotal' => $rooms->count(['status' => RoomStatus::Open]),
        ]);
    }
}
