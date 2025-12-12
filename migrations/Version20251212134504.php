<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251212134504 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE receipt (id INT AUTO_INCREMENT NOT NULL, supplier VARCHAR(255) NOT NULL, status VARCHAR(32) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, warehouse_id INT NOT NULL, INDEX IDX_5399B6455080ECDE (warehouse_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE receipt_line (id INT AUTO_INCREMENT NOT NULL, qty INT NOT NULL, lot_number VARCHAR(255) DEFAULT NULL, expiration_date DATE DEFAULT NULL, receipt_id INT NOT NULL, product_id INT NOT NULL, location_id INT NOT NULL, INDEX IDX_476F8F7A2B5CA896 (receipt_id), INDEX IDX_476F8F7A4584665A (product_id), INDEX IDX_476F8F7A64D218E (location_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE receipt ADD CONSTRAINT FK_5399B6455080ECDE FOREIGN KEY (warehouse_id) REFERENCES warehouse (id)');
        $this->addSql('ALTER TABLE receipt_line ADD CONSTRAINT FK_476F8F7A2B5CA896 FOREIGN KEY (receipt_id) REFERENCES receipt (id)');
        $this->addSql('ALTER TABLE receipt_line ADD CONSTRAINT FK_476F8F7A4584665A FOREIGN KEY (product_id) REFERENCES product (id)');
        $this->addSql('ALTER TABLE receipt_line ADD CONSTRAINT FK_476F8F7A64D218E FOREIGN KEY (location_id) REFERENCES location (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE receipt DROP FOREIGN KEY FK_5399B6455080ECDE');
        $this->addSql('ALTER TABLE receipt_line DROP FOREIGN KEY FK_476F8F7A2B5CA896');
        $this->addSql('ALTER TABLE receipt_line DROP FOREIGN KEY FK_476F8F7A4584665A');
        $this->addSql('ALTER TABLE receipt_line DROP FOREIGN KEY FK_476F8F7A64D218E');
        $this->addSql('DROP TABLE receipt');
        $this->addSql('DROP TABLE receipt_line');
    }
}
