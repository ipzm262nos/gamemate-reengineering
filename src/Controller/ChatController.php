<?php

namespace App\Controller;

use App\Entity\Chat;
use App\Entity\GameRoom;
use App\Entity\Message;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class ChatController extends AbstractController
{
    #[Route('/rooms/{id}/chat', name: 'room_chat', methods: ['GET', 'POST'])]
    public function chat(GameRoom $room, Request $request, EntityManagerInterface $em): Response {
        $this->denyAccessUnlessGranted('ROLE_PLAYER');
        if ($room->getStatus() === GameRoom::STATUS_CLOSED) return $this->redirectToRoute('room_list');

        if ($request->isMethod('POST')) {
            $msg = (new Message())->setText(trim($request->request->get('text')))
                ->setAuthor($this->getUser())->setChat($room->getChat());
            $em->persist($msg); $em->flush();
            return $request->isXmlHttpRequest() ? new JsonResponse(['ok' => true]) : $this->redirectToRoute('room_chat', ['id' => $room->getId()]);
        }
        return $this->render('chat/base.html.twig', ['room' => $room]);
    }

    #[Route('/rooms/{id}/messages', name: 'room_messages', methods: ['GET'])]
    public function messages(GameRoom $room): JsonResponse {
        if ($room->getStatus() === GameRoom::STATUS_CLOSED) return new JsonResponse(['status' => 'closed', 'messages' => []]);

        $kyivTimeZone = new \DateTimeZone('Europe/Kyiv');
        $msgs = array_map(function($m) use ($kyivTimeZone) {
            $author = $m->getAuthor();
            return [
                'authorId' => $author->getId(),
                'author' => $author->getProfile() ? $author->getProfile()->getNickname() : $author->getUsername(),
                'text' => $m->getText(),
                'createdAt' => $m->getCreatedAt()->setTimezone($kyivTimeZone)->format('H:i')
            ];
        }, $room->getChat() ? $room->getChat()->getMessages()->toArray() : []);

        $participants = array_map(fn($u) => [
            'id' => $u->getId(),
            'name' => $u->getProfile() ? $u->getProfile()->getNickname() : $u->getUsername()
        ], $room->getParticipants()->toArray());

        return new JsonResponse([
            'messages' => $msgs,
            'participantsCount' => $room->getParticipants()->count(),
            'participants' => $participants,
            'status' => $room->getStatus()
        ]);
    }
}
