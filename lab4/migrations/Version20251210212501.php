<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251210212501 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE product (id INT AUTO_INCREMENT NOT NULL, name VARCHAR(10) NOT NULL, description LONGTEXT NOT NULL, slug VARCHAR(255) NOT NULL, price NUMERIC(8, 2) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE booking CHANGE check_in check_in DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE check_out check_out DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE booking RENAME INDEX idx_e00cedde549213ec TO IDX_E00CEDDECB944F1A');
        $this->addSql('ALTER TABLE maintenance_request CHANGE created_at created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', CHANGE resolved_at resolved_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\'');
        $this->addSql('ALTER TABLE payment CHANGE paid_at paid_at DATETIME NOT NULL COMMENT \'(DC2Type:datetimetz_immutable)\', CHANGE status status VARCHAR(20) NOT NULL');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('DROP TABLE product');
        $this->addSql('ALTER TABLE maintenance_request CHANGE created_at created_at DATETIME NOT NULL, CHANGE resolved_at resolved_at DATETIME DEFAULT NULL');
        $this->addSql('ALTER TABLE booking CHANGE check_in check_in DATETIME NOT NULL, CHANGE check_out check_out DATETIME NOT NULL');
        $this->addSql('ALTER TABLE booking RENAME INDEX idx_e00ceddecb944f1a TO IDX_E00CEDDE549213EC');
        $this->addSql('ALTER TABLE payment CHANGE paid_at paid_at DATETIME NOT NULL, CHANGE status status VARCHAR(50) NOT NULL');
    }
}
