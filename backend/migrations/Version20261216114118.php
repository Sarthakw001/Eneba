<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261216114118 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Seller accounts, admin product hiding, refunds';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE refund (id INT AUTO_INCREMENT NOT NULL, masked_code VARCHAR(64) NOT NULL, amount_cents INT NOT NULL, payment_reference VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, order_id INT NOT NULL, order_item_id INT NOT NULL, INDEX IDX_5B2C14588D9F6D38 (order_id), INDEX IDX_5B2C1458E415FB15 (order_item_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE refund ADD CONSTRAINT FK_5B2C14588D9F6D38 FOREIGN KEY (order_id) REFERENCES purchase_order (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE refund ADD CONSTRAINT FK_5B2C1458E415FB15 FOREIGN KEY (order_item_id) REFERENCES order_item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product ADD active TINYINT DEFAULT 1 NOT NULL');
        $this->addSql('ALTER TABLE purchase_order ADD refunded_cents INT DEFAULT 0 NOT NULL');
        $this->addSql('ALTER TABLE seller ADD user_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE seller ADD CONSTRAINT FK_FB1AD3FCA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE SET NULL');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_FB1AD3FCA76ED395 ON seller (user_id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE refund DROP FOREIGN KEY FK_5B2C14588D9F6D38');
        $this->addSql('ALTER TABLE refund DROP FOREIGN KEY FK_5B2C1458E415FB15');
        $this->addSql('DROP TABLE refund');
        $this->addSql('ALTER TABLE product DROP active');
        $this->addSql('ALTER TABLE purchase_order DROP refunded_cents');
        $this->addSql('ALTER TABLE seller DROP FOREIGN KEY FK_FB1AD3FCA76ED395');
        $this->addSql('DROP INDEX UNIQ_FB1AD3FCA76ED395 ON seller');
        $this->addSql('ALTER TABLE seller DROP user_id');
    }
}
