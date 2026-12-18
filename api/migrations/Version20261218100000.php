<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * project.short_description : VARCHAR(255) -> TEXT
 * (le champ contient le HTML de l'éditeur, qui dépasse vite 255 caractères).
 * Compatible PostgreSQL (prod) et MySQL (local).
 */
final class Version20261218100000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'project.short_description en TEXT';
    }

    public function up(Schema $schema): void
    {
        $platform = $this->connection->getDatabasePlatform();

        if ($platform instanceof PostgreSQLPlatform) {
            $this->addSql('ALTER TABLE project ALTER short_description TYPE TEXT');
        } elseif ($platform instanceof AbstractMySQLPlatform) {
            $this->addSql('ALTER TABLE project MODIFY short_description LONGTEXT NOT NULL');
        } else {
            $this->abortIf(true, 'Plateforme de base de données non gérée par cette migration.');
        }
    }

    public function down(Schema $schema): void
    {
        $platform = $this->connection->getDatabasePlatform();

        // Attention : échoue si des descriptions courtes dépassent 255 caractères
        if ($platform instanceof PostgreSQLPlatform) {
            $this->addSql('ALTER TABLE project ALTER short_description TYPE VARCHAR(255)');
        } elseif ($platform instanceof AbstractMySQLPlatform) {
            $this->addSql('ALTER TABLE project MODIFY short_description VARCHAR(255) NOT NULL');
        }
    }
}
