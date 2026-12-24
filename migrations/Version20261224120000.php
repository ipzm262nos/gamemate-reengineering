<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Замінює 19 старих міграцій, які не розгорталися на чистій базі.
 * Створює таблиці версії v1-legacy; на наявній базі нічого не робить.
 */
final class Version20261224120000 extends AbstractMigration
{
    private const OPTIONS = 'DEFAULT CHARACTER SET utf8mb4 ENGINE = InnoDB';

    public function getDescription(): string
    {
        return 'Базова схема (v1-legacy)';
    }

    public function isTransactional(): bool
    {
        return false; // MySQL фіксує кожен DDL-запит одразу
    }

    public function up(Schema $schema): void
    {
        // Не skipIf(): пропущена міграція не записується як виконана
        if ($schema->hasTable('users')) {
            $this->write('Таблиці вже існують, створення пропущено.');

            return;
        }

        $tables = [
            'users' => 'id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, username VARCHAR(50) NOT NULL, password VARCHAR(255) NOT NULL, roles JSON NOT NULL, blocked TINYINT DEFAULT 0 NOT NULL, rating DOUBLE PRECISION DEFAULT 5 NOT NULL, UNIQUE INDEX UNIQ_1483A5E9E7927C74 (email), PRIMARY KEY (id)',
            'genre' => 'id INT AUTO_INCREMENT NOT NULL, title VARCHAR(100) NOT NULL, UNIQUE INDEX UNIQ_835033F82B36786B (title), PRIMARY KEY (id)',
            'game' => 'id INT AUTO_INCREMENT NOT NULL, title VARCHAR(255) NOT NULL, PRIMARY KEY (id)',
            'game_genre' => 'game_id INT NOT NULL, genre_id INT NOT NULL, INDEX IDX_B1634A77E48FD905 (game_id), INDEX IDX_B1634A774296D31F (genre_id), PRIMARY KEY (game_id, genre_id)',
            'profile' => 'id INT AUTO_INCREMENT NOT NULL, nickname VARCHAR(50) NOT NULL, skill_level VARCHAR(20) NOT NULL, bio LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_8157AA0FA76ED395 (user_id), PRIMARY KEY (id)',
            'profile_game' => 'profile_id INT NOT NULL, game_id INT NOT NULL, INDEX IDX_95E3BE18CCFA12B8 (profile_id), INDEX IDX_95E3BE18E48FD905 (game_id), PRIMARY KEY (profile_id, game_id)',
            'game_room' => 'id INT AUTO_INCREMENT NOT NULL, room_code VARCHAR(20) NOT NULL, max_players INT NOT NULL, status VARCHAR(20) NOT NULL, game_id INT NOT NULL, owner_id INT NOT NULL, UNIQUE INDEX UNIQ_998A3DB71411DAFC (room_code), INDEX IDX_998A3DB7E48FD905 (game_id), INDEX IDX_998A3DB77E3C61F9 (owner_id), PRIMARY KEY (id)',
            'game_room_user' => 'game_room_id INT NOT NULL, user_id INT NOT NULL, INDEX IDX_3C31FD2FC1D50FBC (game_room_id), INDEX IDX_3C31FD2FA76ED395 (user_id), PRIMARY KEY (game_room_id, user_id)',
            'chat' => 'id INT AUTO_INCREMENT NOT NULL, room_id INT NOT NULL, UNIQUE INDEX UNIQ_659DF2AA54177093 (room_id), PRIMARY KEY (id)',
            'message' => 'id INT AUTO_INCREMENT NOT NULL, text LONGTEXT NOT NULL, created_at DATETIME NOT NULL, author_id INT NOT NULL, chat_id INT NOT NULL, INDEX IDX_B6BD307FF675F31B (author_id), INDEX IDX_B6BD307F1A9A7125 (chat_id), PRIMARY KEY (id)',
            'review' => 'id INT AUTO_INCREMENT NOT NULL, text LONGTEXT NOT NULL, score INT NOT NULL, status VARCHAR(20) NOT NULL, moderated_at DATETIME DEFAULT NULL, author_id INT NOT NULL, target_id INT NOT NULL, moderated_by_id INT DEFAULT NULL, INDEX IDX_794381C6F675F31B (author_id), INDEX IDX_794381C6158E0B66 (target_id), INDEX IDX_794381C68EDA19B0 (moderated_by_id), PRIMARY KEY (id)',
        ];
        foreach ($tables as $name => $definition) {
            $this->addSql(sprintf('CREATE TABLE %s (%s) %s', $name, $definition, self::OPTIONS));
        }
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Відкат стер би всі дані. Використайте резервну копію.');
    }
}
