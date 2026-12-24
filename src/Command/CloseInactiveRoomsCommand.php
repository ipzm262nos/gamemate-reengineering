<?php

namespace App\Command;

use App\Service\RoomService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:close-inactive-rooms', description: 'Закриває кімнати, у яких давно немає повідомлень')]
class CloseInactiveRoomsCommand extends Command
{
    public function __construct(private readonly RoomService $rooms)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('hours', null, InputOption::VALUE_REQUIRED, 'Скільки годин без повідомлень вважати неактивністю', '24');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $hours = filter_var($input->getOption('hours'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($hours === false) {
            $io->error('Кількість годин має бути цілим числом від 1.');

            return Command::INVALID;
        }

        $closed = $this->rooms->closeInactive(new \DateTimeImmutable("-$hours hours"));
        $io->success("Закрито кімнат: $closed.");

        return Command::SUCCESS;
    }
}
