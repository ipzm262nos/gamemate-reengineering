<?php

use App\Kernel;
use Doctrine\ORM\Tools\SchemaTool;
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

// Чиста тестова база на кожен запуск. Схема береться з мапінгу, бо старі міграції не розгортаються з нуля.
(static function (): void {
    $kernel = new Kernel('test', true);
    $kernel->boot();
    $em = $kernel->getContainer()->get('doctrine')->getManager();

    $params = $em->getConnection()->getParams();
    $dbName = $params['dbname'];
    if (!str_contains($dbName, '_test')) {
        throw new RuntimeException("Відмова: «{$dbName}» не схожа на тестову базу.");
    }

    unset($params['dbname'], $params['dbname_suffix'], $params['url']);
    $server = Doctrine\DBAL\DriverManager::getConnection($params);
    $server->executeStatement("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4");
    $server->close();

    $tool = new SchemaTool($em);
    $tool->dropDatabase();
    $tool->createSchema($em->getMetadataFactory()->getAllMetadata());
    $kernel->shutdown();
})();
restore_exception_handler();
