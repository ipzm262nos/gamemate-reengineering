<?php

namespace App\Command;

use Doctrine\DBAL\Connection;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:clear-rooms', description: 'Видаляє всі ігрові кімнати з чатами та повідомленнями')]
class ClearRoomsCommand extends Command
{
    public function __construct(private readonly Connection $connection)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Чати, повідомлення й учасників видаляє база (ON DELETE CASCADE)
        $this->connection->executeStatement('DELETE FROM game_room');
        $output->writeln('Всі кімнати видалено.');

        return Command::SUCCESS;
    }
}
