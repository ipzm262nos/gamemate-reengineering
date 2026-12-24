<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261224140000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Бажаний рівень гри та опис кімнати';
    }

    public function isTransactional(): bool
    {
        return false; // MySQL фіксує кожен DDL-запит одразу
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_room ADD skill_level VARCHAR(20) DEFAULT NULL, ADD description VARCHAR(200) DEFAULT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE game_room DROP skill_level, DROP description');
    }
}
