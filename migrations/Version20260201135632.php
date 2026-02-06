<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260201135632 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE gdpr_requests (id INT AUTO_INCREMENT NOT NULL, candidate_id INT DEFAULT NULL, company_id INT DEFAULT NULL, request_type VARCHAR(50) NOT NULL, status VARCHAR(50) NOT NULL, request_details LONGTEXT DEFAULT NULL, data_processed JSON DEFAULT NULL, admin_response LONGTEXT DEFAULT NULL, request_date DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', processed_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', deadline DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_E8724D3A91BD8781 (candidate_id), INDEX IDX_E8724D3A979B1AD6 (company_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE gdpr_requests ADD CONSTRAINT FK_E8724D3A91BD8781 FOREIGN KEY (candidate_id) REFERENCES candidate_profile (id)');
        $this->addSql('ALTER TABLE gdpr_requests ADD CONSTRAINT FK_E8724D3A979B1AD6 FOREIGN KEY (company_id) REFERENCES companies (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE gdpr_requests DROP FOREIGN KEY FK_E8724D3A91BD8781');
        $this->addSql('ALTER TABLE gdpr_requests DROP FOREIGN KEY FK_E8724D3A979B1AD6');
        $this->addSql('DROP TABLE gdpr_requests');
    }
}
