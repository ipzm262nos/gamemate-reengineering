<?php

namespace App\Controller;

use App\Entity\GameRoom;
use App\Entity\Message;
use App\Security\Voter\RoomVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class ChatController extends AbstractController
{
    use CsrfGuardTrait;

    #[Route('/rooms/{id}/chat', name: 'room_chat', methods: ['GET', 'POST'])]
    public function chat(GameRoom $room, Request $request, EntityManagerInterface $em): Response
    {
        $this->denyAccessUnlessGranted('ROLE_PLAYER');
        $this->denyAccessUnlessGranted(RoomVoter::CHAT, $room);
        if ($room->getStatus() === GameRoom::STATUS_CLOSED) {
            return $this->redirectToRoute('room_list');
        }

        if ($request->isMethod('POST')) {
            $this->requireCsrfToken($request, 'chat');
            $text = trim($request->request->get('text', ''));
            if ($text === '') {
                return $request->isXmlHttpRequest()
                    ? new JsonResponse(['error' => 'Повідомлення не може бути порожнім'], 400)
                    : $this->redirectToRoute('room_chat', ['id' => $room->getId()]);
            }

            $msg = (new Message())
                ->setText($text)
                ->setAuthor($this->getUser())
                ->setChat($room->getChat());
            $em->persist($msg);
            $em->flush();

            return $request->isXmlHttpRequest()
                ? new JsonResponse(['ok' => true])
                : $this->redirectToRoute('room_chat', ['id' => $room->getId()]);
        }

        return $this->render('chat/base.html.twig', ['room' => $room]);
    }

    #[Route('/rooms/{id}/messages', name: 'room_messages', methods: ['GET'])]
    public function messages(GameRoom $room): JsonResponse
    {
        $this->denyAccessUnlessGranted(RoomVoter::CHAT, $room);

        if ($room->getStatus() === GameRoom::STATUS_CLOSED) {
            return new JsonResponse(['status' => 'closed', 'messages' => []]);
        }

        $kyivTz = new \DateTimeZone('Europe/Kyiv');

        $messages = $room->getChat()?->getMessages()->toArray() ?? [];
        $msgs = array_map(fn(Message $m) => [
            'authorId' => $m->getAuthor()->getId(),
            'author' => $m->getAuthor()->getDisplayName(),
            'text' => $m->getText(),
            'createdAt' => $m->getCreatedAt()->setTimezone($kyivTz)->format('H:i'),
        ], $messages);

        $participants = array_map(fn($u) => [
            'id' => $u->getId(),
            'name' => $u->getDisplayName(),
        ], $room->getParticipants()->toArray());

        return new JsonResponse([
            'messages' => $msgs,
            'participantsCount' => $room->getParticipants()->count(),
            'participants' => $participants,
            'status' => $room->getStatus(),
        ]);
    }
}
