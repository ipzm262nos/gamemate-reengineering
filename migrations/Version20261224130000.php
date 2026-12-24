<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Один відгук від автора на гравця: лишається найновіший, рейтинги перераховуються.
 */
final class Version20261224130000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Один відгук від автора на гравця';
    }

    public function isTransactional(): bool
    {
        return false; // MySQL фіксує кожен DDL-запит одразу
    }

    public function up(Schema $schema): void
    {
        // DELETE зі з'єднанням таблиці самої з собою залежить від плану запиту й може пропустити рядки,
        // тому список найновіших відгуків спершу матеріалізується у вкладеному запиті
        $this->addSql('DELETE FROM review WHERE id NOT IN (SELECT id FROM (SELECT MAX(id) AS id FROM review GROUP BY author_id, target_id) AS newest)');
        $this->addSql('CREATE UNIQUE INDEX uniq_review_author_target ON review (author_id, target_id)');
        $this->addSql("UPDATE users u LEFT JOIN (SELECT target_id, ROUND(AVG(score), 2) AS average FROM review WHERE status = 'approved' GROUP BY target_id) r ON r.target_id = u.id SET u.rating = COALESCE(r.average, 5)");
    }

    public function down(Schema $schema): void
    {
        $this->throwIrreversibleMigrationException('Видалені відгуки не відновити. Використайте резервну копію.');
    }
}
