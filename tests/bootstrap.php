<?php

use App\Kernel;
use Doctrine\DBAL\DriverManager;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

// Маркер для ClearRoomsOnStartSubscriber: без нього перший запит стер би кімнати посеред тесту.
$markerDir = dirname(__DIR__).'/var/test/var';
if (!is_dir($markerDir)) {
    mkdir($markerDir, 0777, true);
}
file_put_contents($markerDir.'/.rooms_cleared', date('c'));

// Чиста тестова база на кожен запуск. Створюється міграціями, тож тести перевіряють і їх.
(static function (): void {
    $kernel = new Kernel('test', true);
    $kernel->boot();

    $params = $kernel->getContainer()->get('doctrine')->getConnection()->getParams();
    $dbName = $params['dbname'];
    if (!str_contains($dbName, '_test')) {
        throw new RuntimeException("Відмова: «{$dbName}» не схожа на тестову базу.");
    }

    unset($params['dbname'], $params['dbname_suffix'], $params['url']);
    $server = DriverManager::getConnection($params);
    $server->executeStatement("DROP DATABASE IF EXISTS `{$dbName}`");
    $server->executeStatement("CREATE DATABASE `{$dbName}` CHARACTER SET utf8mb4");
    $server->close();

    $app = new Application($kernel);
    $app->setAutoExit(false);
    $output = new BufferedOutput();
    $input = new ArrayInput(['command' => 'doctrine:migrations:migrate']);
    $input->setInteractive(false);
    if ($app->run($input, $output) !== 0) {
        throw new RuntimeException("Міграції не виконалися:\n".$output->fetch());
    }
    $kernel->shutdown();
})();
restore_exception_handler();
