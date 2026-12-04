<?php

declare(strict_types=1);

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Ivoz\Core\Infrastructure\Persistence\Doctrine\LoggableMigration;

final class Version20261204100000 extends LoggableMigration
{
    public function getDescription(): string
    {
        return 'Add click2call Feature';
    }

    public function up(Schema $schema): void
    {
        $this->addSql(
            'INSERT INTO Features (iden, name_en, name_es, name_ca, name_it, name_eu) VALUES (
                    "click2call",
                    "Click2call",
                    "Click2call",
                    "Click2call",
                    "Click2call",
                    "Click2call"
                )'
        );
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DELETE FROM Features WHERE iden = "click2call"');
    }
}
