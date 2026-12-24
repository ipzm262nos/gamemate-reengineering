<?php

namespace App\Tests\Integration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/** Оновлення бази версії v1-legacy (MyISAM, без зовнішніх ключів) новими міграціями. */
class LegacyUpgradeTest extends KernelTestCase
{
    private static Connection $db;

    public static function setUpBeforeClass(): void
    {
        $params = self::bootKernel()->getContainer()->get('doctrine')->getConnection()->getParams();
        self::ensureKernelShutdown();
        $name = $params['dbname'].'_legacy';
        unset($params['dbname'], $params['dbname_suffix'], $params['url']);

        $server = DriverManager::getConnection($params);
        $server->executeStatement("DROP DATABASE IF EXISTS `$name`");
        $server->executeStatement("CREATE DATABASE `$name` CHARACTER SET utf8mb4");
        $server->close();

        self::$db = DriverManager::getConnection(['dbname' => $name] + $params);
        foreach (explode(";\n", trim(file_get_contents(dirname(__DIR__).'/Fixtures/legacy_v1.sql'))) as $sql) {
            self::$db->executeStatement(rtrim($sql, ';'));
        }

        $token = getenv('TEST_TOKEN');
        putenv('TEST_TOKEN='.$token.'_legacy');
        exec(sprintf('"%s" "%s" doctrine:migrations:migrate -n --env=test 2>&1', PHP_BINARY, dirname(__DIR__, 2).'/bin/console'), $output, $code);
        putenv($token === false ? 'TEST_TOKEN' : 'TEST_TOKEN='.$token);
        self::assertSame(0, $code, implode("\n", $output));
    }

    public static function tearDownAfterClass(): void
    {
        self::$db->executeStatement('DROP DATABASE `'.self::$db->getDatabase().'`');
        self::$db->close();
        parent::tearDownAfterClass();
    }

    #[DataProvider('expectedIds')]
    public function testValidRowsSurviveAndOrphansAreRemoved(string $table, string $column, array $expected): void
    {
        self::assertEquals($expected, self::$db->fetchFirstColumn("SELECT $column FROM $table ORDER BY 1"));
    }

    public static function expectedIds(): iterable
    {
        yield ['users', 'id', [1, 2]];
        yield ['game_genre', 'game_id', [1]];
        yield ['game_room', 'id', [1]];
        yield ['game_room_user', 'game_room_id', [1]];
        yield ['chat', 'id', [1]];
        yield ['message', 'id', [1]];
        yield ['review', 'id', [5]];
        yield ['review', 'moderated_by_id', [null]];
        yield ['users', 'rating', [2, 5]];
    }

    public function testSchemaIsInnoDbWithForeignKeys(): void
    {
        self::assertSame(['InnoDB'], self::$db->fetchFirstColumn('SELECT DISTINCT engine FROM information_schema.tables WHERE table_schema = DATABASE()'));
        self::assertEquals(15, self::$db->fetchOne('SELECT COUNT(*) FROM information_schema.referential_constraints WHERE constraint_schema = DATABASE()'));
    }

    public function testOnlyNewMigrationsAreRegistered(): void
    {
        self::assertSame(
            ['DoctrineMigrations\Version20261224120000', 'DoctrineMigrations\Version20261224120100', 'DoctrineMigrations\Version20261224130000', 'DoctrineMigrations\Version20261224140000'],
            self::$db->fetchFirstColumn('SELECT version FROM doctrine_migration_versions ORDER BY version'),
        );
    }
}
