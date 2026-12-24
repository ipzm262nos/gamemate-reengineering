<?php

namespace App\Controller;

use App\Entity\GameRoom;
use App\Entity\Message;
use App\Entity\User;
use App\Exception\DomainRuleException;
use App\Repository\MessageRepository;
use App\Repository\UserRepository;
use App\Security\Voter\RoomVoter;
use App\Service\ChatService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_PLAYER')]
#[IsGranted(RoomVoter::CHAT, subject: 'room')]
class ChatController extends AbstractController
{
    use CsrfGuardTrait;

    #[Route('/rooms/{id}/chat', name: 'room_chat', methods: ['GET'])]
    public function chat(GameRoom $room): Response
    {
        return $room->isOpen()
            ? $this->render('chat/base.html.twig', ['room' => $room, 'maxLength' => ChatService::MAX_LENGTH])
            : $this->redirectToRoute('room_list');
    }

    #[Route('/rooms/{id}/chat', name: 'room_chat_send', methods: ['POST'])]
    public function send(GameRoom $room, Request $request, ChatService $chat, #[CurrentUser] User $user): Response
    {
        $this->requireCsrfToken($request, 'chat');
        if (!$room->isOpen()) {
            return $this->redirectToRoute('room_list');
        }

        $error = null;
        try {
            $chat->post($room, $user, $request->request->getString('text'));
        } catch (DomainRuleException $e) {
            $error = $e->getMessage();
        }

        if (!$request->isXmlHttpRequest()) {
            return $this->redirectToRoute('room_chat', ['id' => $room->getId()]);
        }

        return $error === null
            ? new JsonResponse(['ok' => true])
            : new JsonResponse(['error' => $error], Response::HTTP_BAD_REQUEST);
    }

    #[Route('/rooms/{id}/messages', name: 'room_messages', methods: ['GET'])]
    public function messages(GameRoom $room, Request $request, MessageRepository $messages, UserRepository $users): JsonResponse
    {
        if (!$room->isOpen()) {
            return new JsonResponse(['status' => $room->getStatus(), 'messages' => []]);
        }

        $timezone = new \DateTimeZone('Europe/Kyiv');
        $participants = $users->findParticipants($room);

        return new JsonResponse([
            'messages' => array_map(static fn (Message $m): array => [
                'id' => $m->getId(),
                'authorId' => $m->getAuthor()->getId(),
                'author' => $m->getAuthor()->getDisplayName(),
                'text' => $m->getText(),
                'createdAt' => $m->getCreatedAt()->setTimezone($timezone)->format('H:i'),
            ], $messages->findByRoom($room, $request->query->getInt('after'))),
            'participantsCount' => count($participants),
            'participants' => array_map(static fn (User $u): array => [
                'id' => $u->getId(),
                'name' => $u->getDisplayName(),
            ], $participants),
            'status' => $room->getStatus(),
        ]);
    }
}
