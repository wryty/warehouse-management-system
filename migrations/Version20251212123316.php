<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251212123316 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE inventory (id INT AUTO_INCREMENT NOT NULL, status VARCHAR(32) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, warehouse_id INT NOT NULL, INDEX IDX_B12D4A365080ECDE (warehouse_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('CREATE TABLE inventory_line (id INT AUTO_INCREMENT NOT NULL, expected_qty INT NOT NULL, counted_qty INT DEFAULT NULL, inventory_id INT NOT NULL, location_id INT NOT NULL, product_id INT NOT NULL, INDEX IDX_9BB27BD89EEA759 (inventory_id), INDEX IDX_9BB27BD864D218E (location_id), INDEX IDX_9BB27BD84584665A (product_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE inventory ADD CONSTRAINT FK_B12D4A365080ECDE FOREIGN KEY (warehouse_id) REFERENCES warehouse (id)');
        $this->addSql('ALTER TABLE inventory_line ADD CONSTRAINT FK_9BB27BD89EEA759 FOREIGN KEY (inventory_id) REFERENCES inventory (id)');
        $this->addSql('ALTER TABLE inventory_line ADD CONSTRAINT FK_9BB27BD864D218E FOREIGN KEY (location_id) REFERENCES location (id)');
        $this->addSql('ALTER TABLE inventory_line ADD CONSTRAINT FK_9BB27BD84584665A FOREIGN KEY (product_id) REFERENCES product (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE inventory DROP FOREIGN KEY FK_B12D4A365080ECDE');
        $this->addSql('ALTER TABLE inventory_line DROP FOREIGN KEY FK_9BB27BD89EEA759');
        $this->addSql('ALTER TABLE inventory_line DROP FOREIGN KEY FK_9BB27BD864D218E');
        $this->addSql('ALTER TABLE inventory_line DROP FOREIGN KEY FK_9BB27BD84584665A');
        $this->addSql('DROP TABLE inventory');
        $this->addSql('DROP TABLE inventory_line');
    }
}
