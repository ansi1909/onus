<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260521200721 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Creación de estructura inmutable de inventario (Web3/Event Sourcing)';
    }

    public function up(Schema $schema): void
    {
        // 1. Tabla: products (El catálogo) [cite: 109]
        $this->addSql('
            CREATE TABLE products (
                id CHAR(36) NOT NULL PRIMARY KEY,
                sku VARCHAR(50) UNIQUE NOT NULL,
                name VARCHAR(255) NOT NULL,
                description TEXT DEFAULT NULL,
                unit_measure VARCHAR(20) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        ');

        // 2. Tabla: inventory_events (El "Ledger" o Libro Mayor) [cite: 110]
        $this->addSql('
            CREATE TABLE inventory_events (
                id CHAR(36) NOT NULL PRIMARY KEY,
                product_id CHAR(36) NOT NULL,
                event_type VARCHAR(50) NOT NULL,
                quantity DECIMAL(10, 2) NOT NULL,
                reference_doc VARCHAR(100) DEFAULT NULL,
                user_id CHAR(36) NOT NULL,
                event_timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                previous_hash VARCHAR(64) NOT NULL,
                current_hash VARCHAR(64) NOT NULL,
                CONSTRAINT FK_INVENTORY_PRODUCT FOREIGN KEY (product_id) REFERENCES products (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        ');

        // 3. Tabla: current_stock_snapshots (Para Velocidad) [cite: 111]
        $this->addSql('
            CREATE TABLE current_stock_snapshots (
                product_id CHAR(36) NOT NULL PRIMARY KEY,
                current_quantity DECIMAL(10, 2) NOT NULL,
                last_event_id CHAR(36) DEFAULT NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                CONSTRAINT FK_SNAPSHOT_PRODUCT FOREIGN KEY (product_id) REFERENCES products (id),
                CONSTRAINT FK_SNAPSHOT_EVENT FOREIGN KEY (last_event_id) REFERENCES inventory_events (id)
            ) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB
        ');
    }

    public function down(Schema $schema): void
    {
        // If you want to reverse the migration, remove them in reverse order of their dependencies
        $this->addSql('ALTER TABLE current_stock_snapshots DROP FOREIGN KEY FK_SNAPSHOT_PRODUCT');
        $this->addSql('ALTER TABLE current_stock_snapshots DROP FOREIGN KEY FK_SNAPSHOT_EVENT');
        $this->addSql('ALTER TABLE inventory_events DROP FOREIGN KEY FK_INVENTORY_PRODUCT');
        $this->addSql('DROP TABLE current_stock_snapshots');
        $this->addSql('DROP TABLE inventory_events');
        $this->addSql('DROP TABLE products');
    }
}
