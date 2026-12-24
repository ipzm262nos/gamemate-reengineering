<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Реінжиніринг даних: MyISAM -> InnoDB, очищення «осиротілих» рядків,
 * зовнішні ключі, індекси та обмеження.
 */
final class Version20261224120100 extends AbstractMigration
{
    /** Батьківські таблиці йдуть раніше за дочірні, щоб очищення пройшло каскадом за один прохід. */
    private const FOREIGN_KEYS = [
        // таблиця, колонка, батьківська таблиця, дія, назва ключа
        ['game_genre', 'game_id', 'game', 'CASCADE', 'FK_B1634A77E48FD905'],
        ['game_genre', 'genre_id', 'genre', 'CASCADE', 'FK_B1634A774296D31F'],
        ['profile', 'user_id', 'users', 'CASCADE', 'FK_8157AA0FA76ED395'],
        ['profile_game', 'profile_id', 'profile', 'CASCADE', 'FK_95E3BE18CCFA12B8'],
        ['profile_game', 'game_id', 'game', 'CASCADE', 'FK_95E3BE18E48FD905'],
        ['game_room', 'game_id', 'game', 'CASCADE', 'FK_998A3DB7E48FD905'],
        ['game_room', 'owner_id', 'users', 'CASCADE', 'FK_998A3DB77E3C61F9'],
        ['game_room_user', 'game_room_id', 'game_room', 'CASCADE', 'FK_3C31FD2FC1D50FBC'],
        ['game_room_user', 'user_id', 'users', 'CASCADE', 'FK_3C31FD2FA76ED395'],
        ['chat', 'room_id', 'game_room', 'CASCADE', 'FK_659DF2AA54177093'],
        ['message', 'chat_id', 'chat', 'CASCADE', 'FK_B6BD307F1A9A7125'],
        ['message', 'author_id', 'users', 'CASCADE', 'FK_B6BD307FF675F31B'],
        ['review', 'author_id', 'users', 'CASCADE', 'FK_794381C6F675F31B'],
        ['review', 'target_id', 'users', 'CASCADE', 'FK_794381C6158E0B66'],
        ['review', 'moderated_by_id', 'users', 'SET NULL', 'FK_794381C68EDA19B0'],
    ];

    public function getDescription(): string
    {
        return 'InnoDB, зовнішні ключі, індекси та обмеження';
    }

    public function isTransactional(): bool
    {
        return false; // MySQL фіксує кожен DDL-запит одразу
    }

    public function preUp(Schema $schema): void
    {
        $duplicates = $this->connection->fetchFirstColumn('SELECT username FROM users GROUP BY username HAVING COUNT(*) > 1');
        $this->abortIf($duplicates !== [], 'Спершу перейменуйте користувачів з однаковими нікнеймами: '.implode(', ', $duplicates));
    }

    public function up(Schema $schema): void
    {
        foreach (['users', 'genre', 'game', 'game_genre', 'profile', 'profile_game', 'game_room', 'game_room_user', 'chat', 'message', 'review', 'doctrine_migration_versions'] as $table) {
            $this->addSql("ALTER TABLE $table ENGINE = InnoDB");
        }

        foreach (self::FOREIGN_KEYS as [$table, $column, $parent, $onDelete]) {
            $this->addSql($onDelete === 'SET NULL'
                ? "UPDATE $table c LEFT JOIN $parent p ON p.id = c.$column SET c.$column = NULL WHERE p.id IS NULL"
                : "DELETE c FROM $table c LEFT JOIN $parent p ON p.id = c.$column WHERE p.id IS NULL");
        }

        foreach (self::FOREIGN_KEYS as [$table, $column, $parent, $onDelete, $name]) {
            $this->addSql("ALTER TABLE $table ADD CONSTRAINT $name FOREIGN KEY ($column) REFERENCES $parent (id) ON DELETE $onDelete");
        }

        $this->addSql('CREATE UNIQUE INDEX UNIQ_1483A5E9F85E0677 ON users (username)');
        $this->addSql('CREATE INDEX idx_game_room_status ON game_room (status)');
        $this->addSql('CREATE INDEX idx_message_chat_created ON message (chat_id, created_at)');
        $this->addSql('CREATE INDEX idx_review_target_status ON review (target_id, status)');
        $this->addSql('CREATE INDEX idx_review_status ON review (status)');

        $this->addSql('ALTER TABLE review ADD CONSTRAINT chk_review_score CHECK (score BETWEEN 1 AND 5)');
        $this->addSql('ALTER TABLE game_room ADD CONSTRAINT chk_room_max_players CHECK (max_players BETWEEN 2 AND 10)');

        // Записи про вилучені міграції 2025 року більше не потрібні
        $this->addSql("DELETE FROM doctrine_migration_versions WHERE version LIKE '%Version202512%'");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Очищені рядки не відновити. Використайте резервну копію.');
    }
}
