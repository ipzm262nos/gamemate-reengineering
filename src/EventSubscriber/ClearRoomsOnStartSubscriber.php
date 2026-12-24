<?php

namespace App\EventSubscriber;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\CacheClearer\CacheClearerInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class ClearRoomsOnStartSubscriber implements EventSubscriberInterface, CacheClearerInterface
{
    private string $markerFile;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UrlGeneratorInterface $urlGenerator,
        string $projectDir,
    ) {
        $this->markerFile = $projectDir . '/var/.rooms_cleared';
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['onKernelRequest', 255]];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest() || file_exists($this->markerFile)) {
            return;
        }

        file_put_contents($this->markerFile, date('c'));

        $conn = $this->em->getConnection();
        $conn->executeStatement('DELETE FROM message');
        $conn->executeStatement('DELETE FROM chat');
        $conn->executeStatement('DELETE FROM game_room_user');
        $conn->executeStatement('DELETE FROM game_room');

        $path = $event->getRequest()->getPathInfo();
        if (preg_match('#^/rooms/\d+#', $path)) {
            $event->setResponse(new RedirectResponse($this->urlGenerator->generate('room_list')));
        }
    }

    public function clear(string $cacheDir): void
    {
        if (file_exists($this->markerFile)) {
            unlink($this->markerFile);
        }
    }
}
