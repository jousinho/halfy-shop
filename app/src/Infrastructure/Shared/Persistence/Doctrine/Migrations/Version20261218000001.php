<?php

declare(strict_types=1);

namespace App\Infrastructure\Shared\Persistence\Doctrine\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261218000001 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create page_views and artwork_interactions tables for visit statistics';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("CREATE TABLE page_views (
            id            VARCHAR(36)  NOT NULL,
            occurred_on   DATETIME     NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            path          VARCHAR(500) NOT NULL,
            source        VARCHAR(20)  NOT NULL,
            referrer_host VARCHAR(255) DEFAULT NULL,
            country_code  VARCHAR(2)   DEFAULT NULL,
            device        VARCHAR(10)  NOT NULL,
            visitor_hash  VARCHAR(64)  NOT NULL,
            is_landing    TINYINT(1)   NOT NULL,
            INDEX idx_page_views_occurred_on (occurred_on),
            INDEX idx_page_views_visitor (visitor_hash, occurred_on),
            PRIMARY KEY (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");

        $this->addSql("CREATE TABLE artwork_interactions (
            id           VARCHAR(36) NOT NULL,
            occurred_on  DATETIME    NOT NULL COMMENT '(DC2Type:datetime_immutable)',
            type         VARCHAR(20) NOT NULL,
            artwork_id   VARCHAR(36) NOT NULL,
            visitor_hash VARCHAR(64) NOT NULL,
            INDEX idx_artwork_interactions_occurred_on (occurred_on),
            INDEX idx_artwork_interactions_visitor (visitor_hash, type, artwork_id),
            PRIMARY KEY (id)
        ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE artwork_interactions');
        $this->addSql('DROP TABLE page_views');
    }
}
