<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261214185946 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE api_token (id INT AUTO_INCREMENT NOT NULL, token_hash VARCHAR(64) NOT NULL, created_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_7BA2F5EBB3BC57DA (token_hash), INDEX IDX_7BA2F5EBA76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE app_user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, display_name VARCHAR(60) NOT NULL, password VARCHAR(255) NOT NULL, roles JSON NOT NULL, created_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_88BDF3E9E7927C74 (email), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE banner (id INT AUTO_INCREMENT NOT NULL, placement VARCHAR(20) NOT NULL, title VARCHAR(120) NOT NULL, subtitle VARCHAR(255) NOT NULL, cta_label VARCHAR(40) NOT NULL, cta_url VARCHAR(255) NOT NULL, image_url VARCHAR(255) NOT NULL, position INT NOT NULL, active TINYINT NOT NULL, starts_at DATETIME DEFAULT NULL, ends_at DATETIME DEFAULT NULL, INDEX idx_banner_placement (placement, active, position), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE genre (id INT AUTO_INCREMENT NOT NULL, slug VARCHAR(60) NOT NULL, name VARCHAR(80) NOT NULL, UNIQUE INDEX UNIQ_835033F8989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE homepage_block (id INT AUTO_INCREMENT NOT NULL, block_key VARCHAR(60) NOT NULL, provider VARCHAR(40) NOT NULL, title VARCHAR(120) DEFAULT NULL, view_all_url VARCHAR(255) DEFAULT NULL, position INT NOT NULL, enabled TINYINT NOT NULL, settings JSON NOT NULL, UNIQUE INDEX UNIQ_D6D2B0ADE81B6293 (block_key), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE offer (id INT AUTO_INCREMENT NOT NULL, price_cents INT NOT NULL, stock INT NOT NULL, active TINYINT NOT NULL, created_at DATETIME NOT NULL, product_id INT NOT NULL, seller_id INT NOT NULL, INDEX idx_offer_price (product_id, active, stock, price_cents), UNIQUE INDEX uniq_offer_product_seller (product_id, seller_id), INDEX IDX_29D6873E4584665A (product_id), INDEX IDX_29D6873E8DE820D9 (seller_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE order_item (id INT AUTO_INCREMENT NOT NULL, product_title VARCHAR(200) NOT NULL, seller_name VARCHAR(80) NOT NULL, unit_price_cents INT NOT NULL, quantity INT NOT NULL, order_id INT NOT NULL, offer_id INT NOT NULL, product_id INT NOT NULL, INDEX IDX_52EA1F098D9F6D38 (order_id), INDEX IDX_52EA1F0953C674EE (offer_id), INDEX IDX_52EA1F094584665A (product_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE platform (id INT AUTO_INCREMENT NOT NULL, slug VARCHAR(60) NOT NULL, name VARCHAR(80) NOT NULL, activation_hint VARCHAR(255) NOT NULL, sort_order INT NOT NULL, UNIQUE INDEX UNIQ_3952D0CB989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE product (id INT AUTO_INCREMENT NOT NULL, slug VARCHAR(190) NOT NULL, title VARCHAR(200) NOT NULL, game_group VARCHAR(120) NOT NULL, type VARCHAR(20) NOT NULL, description LONGTEXT NOT NULL, developer VARCHAR(120) DEFAULT NULL, publisher VARCHAR(120) DEFAULT NULL, release_date DATETIME DEFAULT NULL, msrp_cents INT NOT NULL, popularity INT NOT NULL, search_aliases VARCHAR(255) NOT NULL, cover_url VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL, platform_id INT NOT NULL, region_id INT NOT NULL, UNIQUE INDEX UNIQ_D34A04AD989D9B62 (slug), INDEX idx_product_type (type), INDEX idx_product_game_group (game_group), INDEX idx_product_release (release_date), INDEX IDX_D34A04ADFFE6496F (platform_id), INDEX IDX_D34A04AD98260155 (region_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE product_genre (product_id INT NOT NULL, genre_id INT NOT NULL, INDEX IDX_220C48A44584665A (product_id), INDEX IDX_220C48A44296D31F (genre_id), PRIMARY KEY (product_id, genre_id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE product_key (id INT AUTO_INCREMENT NOT NULL, code VARCHAR(64) NOT NULL, status VARCHAR(16) NOT NULL, sold_at DATETIME DEFAULT NULL, revealed_at DATETIME DEFAULT NULL, offer_id INT NOT NULL, order_item_id INT DEFAULT NULL, INDEX idx_key_offer_status (offer_id, status), INDEX IDX_6ABFFFB653C674EE (offer_id), INDEX IDX_6ABFFFB6E415FB15 (order_item_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE purchase_order (id INT AUTO_INCREMENT NOT NULL, reference VARCHAR(20) NOT NULL, status VARCHAR(16) NOT NULL, total_cents INT NOT NULL, currency VARCHAR(3) NOT NULL, created_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, paid_at DATETIME DEFAULT NULL, payment_reference VARCHAR(64) DEFAULT NULL, card_brand VARCHAR(20) DEFAULT NULL, card_last4 VARCHAR(4) DEFAULT NULL, last_payment_error VARCHAR(255) DEFAULT NULL, user_id INT NOT NULL, UNIQUE INDEX UNIQ_21E210B2AEA34913 (reference), INDEX idx_order_status_expires (status, expires_at), INDEX IDX_21E210B2A76ED395 (user_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE region (id INT AUTO_INCREMENT NOT NULL, slug VARCHAR(60) NOT NULL, name VARCHAR(80) NOT NULL, description VARCHAR(255) NOT NULL, sort_order INT NOT NULL, UNIQUE INDEX UNIQ_F62F176989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE search_log (id INT AUTO_INCREMENT NOT NULL, query VARCHAR(100) NOT NULL, results_count INT NOT NULL, created_at DATETIME NOT NULL, INDEX idx_search_log_created (created_at), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE seller (id INT AUTO_INCREMENT NOT NULL, slug VARCHAR(80) NOT NULL, name VARCHAR(80) NOT NULL, rating NUMERIC(4, 2) NOT NULL, reviews_count INT NOT NULL, verified TINYINT NOT NULL, avatar_color VARCHAR(7) NOT NULL, joined_at DATETIME NOT NULL, UNIQUE INDEX UNIQ_FB1AD3FC989D9B62 (slug), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE api_token ADD CONSTRAINT FK_7BA2F5EBA76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE offer ADD CONSTRAINT FK_29D6873E4584665A FOREIGN KEY (product_id) REFERENCES product (id)');
        $this->addSql('ALTER TABLE offer ADD CONSTRAINT FK_29D6873E8DE820D9 FOREIGN KEY (seller_id) REFERENCES seller (id)');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F098D9F6D38 FOREIGN KEY (order_id) REFERENCES purchase_order (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F0953C674EE FOREIGN KEY (offer_id) REFERENCES offer (id)');
        $this->addSql('ALTER TABLE order_item ADD CONSTRAINT FK_52EA1F094584665A FOREIGN KEY (product_id) REFERENCES product (id)');
        $this->addSql('ALTER TABLE product ADD CONSTRAINT FK_D34A04ADFFE6496F FOREIGN KEY (platform_id) REFERENCES platform (id)');
        $this->addSql('ALTER TABLE product ADD CONSTRAINT FK_D34A04AD98260155 FOREIGN KEY (region_id) REFERENCES region (id)');
        $this->addSql('ALTER TABLE product_genre ADD CONSTRAINT FK_220C48A44584665A FOREIGN KEY (product_id) REFERENCES product (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_genre ADD CONSTRAINT FK_220C48A44296D31F FOREIGN KEY (genre_id) REFERENCES genre (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE product_key ADD CONSTRAINT FK_6ABFFFB653C674EE FOREIGN KEY (offer_id) REFERENCES offer (id)');
        $this->addSql('ALTER TABLE product_key ADD CONSTRAINT FK_6ABFFFB6E415FB15 FOREIGN KEY (order_item_id) REFERENCES order_item (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE purchase_order ADD CONSTRAINT FK_21E210B2A76ED395 FOREIGN KEY (user_id) REFERENCES app_user (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE api_token DROP FOREIGN KEY FK_7BA2F5EBA76ED395');
        $this->addSql('ALTER TABLE offer DROP FOREIGN KEY FK_29D6873E4584665A');
        $this->addSql('ALTER TABLE offer DROP FOREIGN KEY FK_29D6873E8DE820D9');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F098D9F6D38');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F0953C674EE');
        $this->addSql('ALTER TABLE order_item DROP FOREIGN KEY FK_52EA1F094584665A');
        $this->addSql('ALTER TABLE product DROP FOREIGN KEY FK_D34A04ADFFE6496F');
        $this->addSql('ALTER TABLE product DROP FOREIGN KEY FK_D34A04AD98260155');
        $this->addSql('ALTER TABLE product_genre DROP FOREIGN KEY FK_220C48A44584665A');
        $this->addSql('ALTER TABLE product_genre DROP FOREIGN KEY FK_220C48A44296D31F');
        $this->addSql('ALTER TABLE product_key DROP FOREIGN KEY FK_6ABFFFB653C674EE');
        $this->addSql('ALTER TABLE product_key DROP FOREIGN KEY FK_6ABFFFB6E415FB15');
        $this->addSql('ALTER TABLE purchase_order DROP FOREIGN KEY FK_21E210B2A76ED395');
        $this->addSql('DROP TABLE api_token');
        $this->addSql('DROP TABLE app_user');
        $this->addSql('DROP TABLE banner');
        $this->addSql('DROP TABLE genre');
        $this->addSql('DROP TABLE homepage_block');
        $this->addSql('DROP TABLE offer');
        $this->addSql('DROP TABLE order_item');
        $this->addSql('DROP TABLE platform');
        $this->addSql('DROP TABLE product');
        $this->addSql('DROP TABLE product_genre');
        $this->addSql('DROP TABLE product_key');
        $this->addSql('DROP TABLE purchase_order');
        $this->addSql('DROP TABLE region');
        $this->addSql('DROP TABLE search_log');
        $this->addSql('DROP TABLE seller');
    }
}
