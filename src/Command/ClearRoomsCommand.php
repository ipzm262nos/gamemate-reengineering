<?php

namespace App\Command;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:clear-rooms', description: 'Видаляє всі ігрові кімнати з чатами та повідомленнями')]
class ClearRoomsCommand extends Command
{
    private string $markerFile;

    public function __construct(
        private readonly EntityManagerInterface $em,
        string $projectDir,
    ) {
        parent::__construct();
        $this->markerFile = $projectDir . '/var/.rooms_cleared';
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $conn = $this->em->getConnection();
        $conn->executeStatement('DELETE FROM message');
        $conn->executeStatement('DELETE FROM chat');
        $conn->executeStatement('DELETE FROM game_room_user');
        $conn->executeStatement('DELETE FROM game_room');

        if (file_exists($this->markerFile)) {
            unlink($this->markerFile);
        }

        $output->writeln('Всі кімнати видалено.');

        return Command::SUCCESS;
    }
}
