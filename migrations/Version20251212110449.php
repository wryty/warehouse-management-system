<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251212110449 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE picking_order (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(32) NOT NULL, created_at DATETIME NOT NULL, PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE picking_order_item (id INT AUTO_INCREMENT NOT NULL, quantity INT NOT NULL, order_id INT NOT NULL, product_id INT NOT NULL, INDEX IDX_E0112F238D9F6D38 (order_id), INDEX IDX_E0112F234584665A (product_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE picking_order_item ADD CONSTRAINT FK_E0112F238D9F6D38 FOREIGN KEY (order_id) REFERENCES picking_order (id)');
        $this->addSql('ALTER TABLE picking_order_item ADD CONSTRAINT FK_E0112F234584665A FOREIGN KEY (product_id) REFERENCES product (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE picking_order_item DROP FOREIGN KEY FK_E0112F238D9F6D38');
        $this->addSql('ALTER TABLE picking_order_item DROP FOREIGN KEY FK_E0112F234584665A');
        $this->addSql('DROP TABLE picking_order');
        $this->addSql('DROP TABLE picking_order_item');
    }
}
