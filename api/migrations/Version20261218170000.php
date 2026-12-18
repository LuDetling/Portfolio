<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use App\Service\ProjectSlugger;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * project.slug : adresse des pages projets (/projets/{slug}).
 * Les projets existants reçoivent un slug calculé depuis leur titre.
 * Compatible PostgreSQL (prod) et MySQL (local).
 */
final class Version20261218170000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'project.slug (unique), rempli depuis le titre';
    }

    public function up(Schema $schema): void
    {
        $platform = $this->connection->getDatabasePlatform();
        $this->abortIf(
            !$platform instanceof PostgreSQLPlatform && !$platform instanceof AbstractMySQLPlatform,
            'Plateforme de base de données non gérée par cette migration.'
        );

        $this->addSql('ALTER TABLE project ADD slug VARCHAR(255) DEFAULT NULL');

        // Slugs uniques pour les projets existants (le plus ancien garde le slug « nu »)
        $used = [];
        foreach ($this->connection->fetchAllAssociative('SELECT id, title FROM project ORDER BY id') as $row) {
            $base = ProjectSlugger::slugify((string) $row['title']);
            $slug = $base;
            for ($i = 2; isset($used[$slug]); ++$i) {
                $slug = $base.'-'.$i;
            }
            $used[$slug] = true;
            $this->addSql('UPDATE project SET slug = ? WHERE id = ?', [$slug, (int) $row['id']]);
        }

        if ($platform instanceof PostgreSQLPlatform) {
            $this->addSql('ALTER TABLE project ALTER slug SET NOT NULL');
        } else {
            $this->addSql('ALTER TABLE project MODIFY slug VARCHAR(255) NOT NULL');
        }
        $this->addSql('CREATE UNIQUE INDEX UNIQ_2FB3D0EE989D9B62 ON project (slug)');
    }

    public function down(Schema $schema): void
    {
        $platform = $this->connection->getDatabasePlatform();

        if ($platform instanceof PostgreSQLPlatform) {
            $this->addSql('DROP INDEX UNIQ_2FB3D0EE989D9B62');
        } else {
            $this->addSql('DROP INDEX UNIQ_2FB3D0EE989D9B62 ON project');
        }
        $this->addSql('ALTER TABLE project DROP slug');
    }
}
