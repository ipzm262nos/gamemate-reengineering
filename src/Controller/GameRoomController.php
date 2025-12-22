<?php

namespace App\Controller;

use App\Entity\Chat;
use App\Entity\GameRoom;
use App\Entity\Message;
use App\Entity\Review;
use App\Entity\User;
use App\Repository\GameRepository;
use App\Repository\GameRoomRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GameRoomController extends AbstractController
{

    #[Route('/', name: 'app_home')]
    public function index(): Response {
        return $this->redirectToRoute('room_list');
    }

    #[Route('/rooms', name: 'room_list')]
    public function list(GameRoomRepository $repo): Response {
        return $this->render('room/list.html.twig', [
            'rooms' => $repo->findBy(['status' => GameRoom::STATUS_OPEN], ['id' => 'DESC'])
        ]);
    }

    #[Route('/user/{id}/review', name: 'user_review_add', methods: ['POST'])]
    public function addReview(User $user, Request $request, EntityManagerInterface $em): Response {
        $this->denyAccessUnlessGranted('ROLE_PLAYER');
        $author = $this->getUser();

        if ($author === $user) {
            $this->addFlash('error', 'Ви не можете оцінювати самого себе.');
            return $this->redirectToRoute('user_profile_view', ['id' => $user->getId()]);
        }

        $review = (new Review())
            ->setAuthor($author)
            ->setTarget($user)
            ->setScore((int)$request->request->get('score'))
            ->setText(trim($request->request->get('text')))
            ->setStatus(Review::STATUS_PENDING);

        $em->persist($review);
        $em->flush();

        $this->addFlash('success', 'Дякуємо! Відгук надіслано на модерацію.');

        return $this->redirectToRoute('user_profile_view', ['id' => $user->getId()]);
    }

    #[Route('/rooms/create', name: 'room_create', methods: ['GET', 'POST'])]
    public function create(Request $request, GameRepository $games, EntityManagerInterface $em): Response {
        $this->denyAccessUnlessGranted('ROLE_PLAYER');
        if ($request->isMethod('POST')) {
            $max = (int)$request->request->get('maxPlayers');
            if ($max < 2 || $max > 10) {
                $this->addFlash('error', 'Ліміт: 2-10 гравців');
                return $this->redirectToRoute('room_create');
            }
            $game = $games->find($request->request->get('game_id'));
            $room = (new GameRoom())->setRoomCode(strtoupper(bin2hex(random_bytes(3))))
                ->setMaxPlayers($max)->setGame($game)->setOwner($this->getUser());
            $room->addParticipant($this->getUser());
            $chat = (new Chat())->setRoom($room);
            $em->persist($room); $em->persist($chat); $em->flush();
            return $this->redirectToRoute('room_chat', ['id' => $room->getId()]);
        }
        return $this->render('room/create.html.twig', ['games' => $games->findAll()]);
    }

    #[Route('/rooms/{id}/join', name: 'room_join')]
    public function join(GameRoom $room, EntityManagerInterface $em): Response {
        $user = $this->getUser();
        if ($room->getParticipants()->count() >= $room->getMaxPlayers() && !$room->getParticipants()->contains($user)) {
            $this->addFlash('error', 'Кімната заповнена!');
            return $this->redirectToRoute('room_list');
        }

        if (!$room->getParticipants()->contains($user)) {
            $room->addParticipant($user);
            $nickname = $user->getProfile() ? $user->getProfile()->getNickname() : $user->getUsername();
            $msg = (new Message())->setText($nickname . " приєднався 👋")->setAuthor($user)->setChat($room->getChat());
            $em->persist($msg); $em->flush();
        }
        return $this->redirectToRoute('room_chat', ['id' => $room->getId()]);
    }

    #[Route('/rooms/{id}/leave', name: 'room_leave')]
    public function leave(GameRoom $room, EntityManagerInterface $em): Response {
        $user = $this->getUser();
        if ($room->getParticipants()->contains($user)) {
            $nickname = $user->getProfile() ? $user->getProfile()->getNickname() : $user->getUsername();
            $msg = (new Message())->setText($nickname . " залишив кімнату 🚪")->setAuthor($user)->setChat($room->getChat());
            $em->persist($msg);
            $room->removeParticipant($user);
            if ($room->getOwner() === $user) $room->setStatus(GameRoom::STATUS_CLOSED);
            $em->flush();
        }
        return $this->redirectToRoute('room_list');
    }

    #[Route('/api/rooms/data', name: 'api_rooms_data', methods: ['GET'])]
    public function roomsData(GameRoomRepository $repo): JsonResponse {
        $rooms = $repo->findBy(['status' => GameRoom::STATUS_OPEN]);
        $data = array_map(function(GameRoom $r) {
            $game = $r->getGame();
            $genres = array_map(fn($g) => $g->getTitle(), $game->getGenres()->toArray());

            return [
                'id' => $r->getId(),
                'currentPlayers' => $r->getParticipants()->count(),
                'maxPlayers' => $r->getMaxPlayers(),
                'isFull' => $r->getParticipants()->count() >= $r->getMaxPlayers(),
                'gameTitle' => $game->getTitle(),
                'gameGenre' => !empty($genres) ? implode(', ', $genres) : 'Без жанру'
            ];
        }, $rooms);

        return new JsonResponse($data);
    }
}
