<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20260130121010 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE admin (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL, password VARCHAR(255) NOT NULL, first_name VARCHAR(100) NOT NULL, last_name VARCHAR(100) NOT NULL, profile_image VARCHAR(255) DEFAULT NULL, phone VARCHAR(20) DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', is_active TINYINT(1) NOT NULL, UNIQUE INDEX UNIQ_880E0D76E7927C74 (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE audit_logs (id BIGINT AUTO_INCREMENT NOT NULL, user_id INT DEFAULT NULL, action VARCHAR(255) NOT NULL, entity VARCHAR(100) NOT NULL, entity_id BIGINT DEFAULT NULL, old_values JSON DEFAULT NULL, new_values JSON DEFAULT NULL, ip_address VARCHAR(45) DEFAULT NULL, user_agent VARCHAR(500) DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_D62F2858A76ED395 (user_id), INDEX idx_user_date (user_id, created_at), INDEX idx_entity (entity, entity_id), INDEX idx_action (action), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE candidate_contacts (id INT AUTO_INCREMENT NOT NULL, candidate_id INT NOT NULL, phone VARCHAR(30) DEFAULT NULL, whatsapp VARCHAR(30) DEFAULT NULL, UNIQUE INDEX UNIQ_921E57A091BD8781 (candidate_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE candidate_documents (id INT AUTO_INCREMENT NOT NULL, candidate_id INT NOT NULL, document_type VARCHAR(255) NOT NULL, file_path VARCHAR(255) NOT NULL, mime_type VARCHAR(255) NOT NULL, file_size VARCHAR(255) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_BDCBAFA491BD8781 (candidate_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE candidate_languages (id INT AUTO_INCREMENT NOT NULL, candidate_id INT NOT NULL, language VARCHAR(20) NOT NULL, level VARCHAR(10) NOT NULL, INDEX IDX_BFAA8E5591BD8781 (candidate_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE candidate_professional_preferences (id INT AUTO_INCREMENT NOT NULL, candidate_id INT NOT NULL, sector_id INT DEFAULT NULL, search_type VARCHAR(50) DEFAULT NULL, UNIQUE INDEX UNIQ_A6B8B25191BD8781 (candidate_id), INDEX IDX_A6B8B251DE95C867 (sector_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE candidate_profile (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, first_name VARCHAR(100) DEFAULT NULL, last_name VARCHAR(100) DEFAULT NULL, birth_date DATE DEFAULT NULL, gender VARCHAR(20) DEFAULT NULL, nationality VARCHAR(100) DEFAULT NULL, residence VARCHAR(100) DEFAULT NULL, photo VARCHAR(255) DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', UNIQUE INDEX UNIQ_E8607AEA76ED395 (user_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE candidate_qualifications (id INT AUTO_INCREMENT NOT NULL, candidate_id INT NOT NULL, education_level VARCHAR(100) DEFAULT NULL, vocational_training LONGTEXT DEFAULT NULL, work_experience LONGTEXT DEFAULT NULL, UNIQUE INDEX UNIQ_2294182291BD8781 (candidate_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE candidature (id INT AUTO_INCREMENT NOT NULL, offre_id INT NOT NULL, candidate_id INT NOT NULL, statut VARCHAR(50) NOT NULL, date_postulation DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', lettre_motivation LONGTEXT DEFAULT NULL, cv VARCHAR(255) DEFAULT NULL, date_reponse DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', note_admin LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_E33BD3B84CC8505A (offre_id), INDEX IDX_E33BD3B891BD8781 (candidate_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE companies (id INT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, sector_id INT DEFAULT NULL, company_name VARCHAR(255) NOT NULL, name VARCHAR(255) DEFAULT NULL, contact_person VARCHAR(255) NOT NULL, phone VARCHAR(50) DEFAULT NULL, validated_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', address LONGTEXT DEFAULT NULL, website VARCHAR(255) DEFAULT NULL, description LONGTEXT DEFAULT NULL, status VARCHAR(20) DEFAULT \'pending\' NOT NULL, INDEX IDX_8244AA3AA76ED395 (user_id), INDEX IDX_8244AA3ADE95C867 (sector_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE consents (id BIGINT AUTO_INCREMENT NOT NULL, user_id INT NOT NULL, consent_type VARCHAR(100) NOT NULL, accepted TINYINT(1) NOT NULL, ip_address VARCHAR(45) DEFAULT NULL, user_agent VARCHAR(500) DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_6DACD67A76ED395 (user_id), INDEX idx_user_consent_type (user_id, consent_type), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE education_levels (id INT AUTO_INCREMENT NOT NULL, label_vi VARCHAR(255) NOT NULL, label_en VARCHAR(255) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE interest_requests (id INT AUTO_INCREMENT NOT NULL, candidate_id INT NOT NULL, company_id INT NOT NULL, status VARCHAR(50) NOT NULL, admin_note LONGTEXT DEFAULT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_756439191BD8781 (candidate_id), INDEX IDX_7564391979B1AD6 (company_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE offre (id INT AUTO_INCREMENT NOT NULL, company_id INT NOT NULL, titre VARCHAR(255) NOT NULL, description LONGTEXT NOT NULL, type_contrat VARCHAR(50) NOT NULL, lieu VARCHAR(255) NOT NULL, reference VARCHAR(100) NOT NULL, statut VARCHAR(50) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', published_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', expires_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', vues INT DEFAULT 0 NOT NULL, candidatures INT DEFAULT 0 NOT NULL, secteurs JSON DEFAULT NULL, competences_requises JSON DEFAULT NULL, exigences LONGTEXT DEFAULT NULL, avantages LONGTEXT DEFAULT NULL, salaire_min NUMERIC(10, 2) DEFAULT NULL, salaire_max NUMERIC(10, 2) DEFAULT NULL, devise VARCHAR(50) DEFAULT NULL, teletravail_possible TINYINT(1) DEFAULT NULL, experience_requise INT DEFAULT NULL, niveau_etude VARCHAR(100) DEFAULT NULL, UNIQUE INDEX UNIQ_AF86866FAEA34913 (reference), INDEX IDX_AF86866F979B1AD6 (company_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE sectors (id INT AUTO_INCREMENT NOT NULL, name_de VARCHAR(255) NOT NULL, name_en VARCHAR(255) NOT NULL, name_vi VARCHAR(255) NOT NULL, PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE users (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(255) NOT NULL, password VARCHAR(255) NOT NULL, role VARCHAR(20) NOT NULL, status VARCHAR(20) NOT NULL, language VARCHAR(5) NOT NULL, email_verified_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', first_name VARCHAR(100) DEFAULT NULL, last_name VARCHAR(100) DEFAULT NULL, profile_image VARCHAR(255) DEFAULT NULL, UNIQUE INDEX UNIQ_1483A5E9E7927C74 (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', available_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', delivered_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_75EA56E0FB7336F0E3BD61CE16BA31DBBF396750 (queue_name, available_at, delivered_at, id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE audit_logs ADD CONSTRAINT FK_D62F2858A76ED395 FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE candidate_contacts ADD CONSTRAINT FK_921E57A091BD8781 FOREIGN KEY (candidate_id) REFERENCES candidate_profile (id)');
        $this->addSql('ALTER TABLE candidate_documents ADD CONSTRAINT FK_BDCBAFA491BD8781 FOREIGN KEY (candidate_id) REFERENCES candidate_profile (id)');
        $this->addSql('ALTER TABLE candidate_languages ADD CONSTRAINT FK_BFAA8E5591BD8781 FOREIGN KEY (candidate_id) REFERENCES candidate_profile (id)');
        $this->addSql('ALTER TABLE candidate_professional_preferences ADD CONSTRAINT FK_A6B8B25191BD8781 FOREIGN KEY (candidate_id) REFERENCES candidate_profile (id)');
        $this->addSql('ALTER TABLE candidate_professional_preferences ADD CONSTRAINT FK_A6B8B251DE95C867 FOREIGN KEY (sector_id) REFERENCES sectors (id)');
        $this->addSql('ALTER TABLE candidate_profile ADD CONSTRAINT FK_E8607AEA76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE candidate_qualifications ADD CONSTRAINT FK_2294182291BD8781 FOREIGN KEY (candidate_id) REFERENCES candidate_profile (id)');
        $this->addSql('ALTER TABLE candidature ADD CONSTRAINT FK_E33BD3B84CC8505A FOREIGN KEY (offre_id) REFERENCES offre (id)');
        $this->addSql('ALTER TABLE candidature ADD CONSTRAINT FK_E33BD3B891BD8781 FOREIGN KEY (candidate_id) REFERENCES candidate_profile (id)');
        $this->addSql('ALTER TABLE companies ADD CONSTRAINT FK_8244AA3AA76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE companies ADD CONSTRAINT FK_8244AA3ADE95C867 FOREIGN KEY (sector_id) REFERENCES sectors (id)');
        $this->addSql('ALTER TABLE consents ADD CONSTRAINT FK_6DACD67A76ED395 FOREIGN KEY (user_id) REFERENCES users (id)');
        $this->addSql('ALTER TABLE interest_requests ADD CONSTRAINT FK_756439191BD8781 FOREIGN KEY (candidate_id) REFERENCES candidate_profile (id)');
        $this->addSql('ALTER TABLE interest_requests ADD CONSTRAINT FK_7564391979B1AD6 FOREIGN KEY (company_id) REFERENCES companies (id)');
        $this->addSql('ALTER TABLE offre ADD CONSTRAINT FK_AF86866F979B1AD6 FOREIGN KEY (company_id) REFERENCES companies (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE audit_logs DROP FOREIGN KEY FK_D62F2858A76ED395');
        $this->addSql('ALTER TABLE candidate_contacts DROP FOREIGN KEY FK_921E57A091BD8781');
        $this->addSql('ALTER TABLE candidate_documents DROP FOREIGN KEY FK_BDCBAFA491BD8781');
        $this->addSql('ALTER TABLE candidate_languages DROP FOREIGN KEY FK_BFAA8E5591BD8781');
        $this->addSql('ALTER TABLE candidate_professional_preferences DROP FOREIGN KEY FK_A6B8B25191BD8781');
        $this->addSql('ALTER TABLE candidate_professional_preferences DROP FOREIGN KEY FK_A6B8B251DE95C867');
        $this->addSql('ALTER TABLE candidate_profile DROP FOREIGN KEY FK_E8607AEA76ED395');
        $this->addSql('ALTER TABLE candidate_qualifications DROP FOREIGN KEY FK_2294182291BD8781');
        $this->addSql('ALTER TABLE candidature DROP FOREIGN KEY FK_E33BD3B84CC8505A');
        $this->addSql('ALTER TABLE candidature DROP FOREIGN KEY FK_E33BD3B891BD8781');
        $this->addSql('ALTER TABLE companies DROP FOREIGN KEY FK_8244AA3AA76ED395');
        $this->addSql('ALTER TABLE companies DROP FOREIGN KEY FK_8244AA3ADE95C867');
        $this->addSql('ALTER TABLE consents DROP FOREIGN KEY FK_6DACD67A76ED395');
        $this->addSql('ALTER TABLE interest_requests DROP FOREIGN KEY FK_756439191BD8781');
        $this->addSql('ALTER TABLE interest_requests DROP FOREIGN KEY FK_7564391979B1AD6');
        $this->addSql('ALTER TABLE offre DROP FOREIGN KEY FK_AF86866F979B1AD6');
        $this->addSql('DROP TABLE admin');
        $this->addSql('DROP TABLE audit_logs');
        $this->addSql('DROP TABLE candidate_contacts');
        $this->addSql('DROP TABLE candidate_documents');
        $this->addSql('DROP TABLE candidate_languages');
        $this->addSql('DROP TABLE candidate_professional_preferences');
        $this->addSql('DROP TABLE candidate_profile');
        $this->addSql('DROP TABLE candidate_qualifications');
        $this->addSql('DROP TABLE candidature');
        $this->addSql('DROP TABLE companies');
        $this->addSql('DROP TABLE consents');
        $this->addSql('DROP TABLE education_levels');
        $this->addSql('DROP TABLE interest_requests');
        $this->addSql('DROP TABLE offre');
        $this->addSql('DROP TABLE sectors');
        $this->addSql('DROP TABLE users');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
