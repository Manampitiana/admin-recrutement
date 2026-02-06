<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260201140703 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE gdpr_requests DROP FOREIGN KEY FK_E8724D3A91BD8781');
        $this->addSql('DROP INDEX IDX_E8724D3A91BD8781 ON gdpr_requests');
        $this->addSql('ALTER TABLE gdpr_requests ADD user_id INT NOT NULL, ADD processed_by INT DEFAULT NULL, ADD request_id VARCHAR(50) NOT NULL, ADD ip_address VARCHAR(45) DEFAULT NULL, ADD user_agent VARCHAR(255) DEFAULT NULL, ADD is_urgent TINYINT(1) DEFAULT 0 NOT NULL, ADD requires_verification TINYINT(1) DEFAULT 0 NOT NULL, CHANGE candidate_id candidate_profile_id INT DEFAULT NULL');
        $this->addSql('ALTER TABLE gdpr_requests ADD CONSTRAINT FK_E8724D3AA76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE gdpr_requests ADD CONSTRAINT FK_E8724D3AFE3D0586 FOREIGN KEY (candidate_profile_id) REFERENCES candidate_profile (id)');
        $this->addSql('ALTER TABLE gdpr_requests ADD CONSTRAINT FK_E8724D3A888A646A FOREIGN KEY (processed_by) REFERENCES users (id)');
        $this->addSql('CREATE UNIQUE INDEX UNIQ_E8724D3A427EB8A5 ON gdpr_requests (request_id)');
        $this->addSql('CREATE INDEX IDX_E8724D3AA76ED395 ON gdpr_requests (user_id)');
        $this->addSql('CREATE INDEX IDX_E8724D3AFE3D0586 ON gdpr_requests (candidate_profile_id)');
        $this->addSql('CREATE INDEX IDX_E8724D3A888A646A ON gdpr_requests (processed_by)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE gdpr_requests DROP FOREIGN KEY FK_E8724D3AA76ED395');
        $this->addSql('ALTER TABLE gdpr_requests DROP FOREIGN KEY FK_E8724D3AFE3D0586');
        $this->addSql('ALTER TABLE gdpr_requests DROP FOREIGN KEY FK_E8724D3A888A646A');
        $this->addSql('DROP INDEX UNIQ_E8724D3A427EB8A5 ON gdpr_requests');
        $this->addSql('DROP INDEX IDX_E8724D3AA76ED395 ON gdpr_requests');
        $this->addSql('DROP INDEX IDX_E8724D3AFE3D0586 ON gdpr_requests');
        $this->addSql('DROP INDEX IDX_E8724D3A888A646A ON gdpr_requests');
        $this->addSql('ALTER TABLE gdpr_requests ADD candidate_id INT DEFAULT NULL, DROP user_id, DROP candidate_profile_id, DROP processed_by, DROP request_id, DROP ip_address, DROP user_agent, DROP is_urgent, DROP requires_verification');
        $this->addSql('ALTER TABLE gdpr_requests ADD CONSTRAINT FK_E8724D3A91BD8781 FOREIGN KEY (candidate_id) REFERENCES candidate_profile (id) ON UPDATE NO ACTION ON DELETE NO ACTION');
        $this->addSql('CREATE INDEX IDX_E8724D3A91BD8781 ON gdpr_requests (candidate_id)');
    }
}
