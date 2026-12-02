<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261201143003 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE absence (id INT AUTO_INCREMENT NOT NULL, start_date DATE NOT NULL, end_date DATE NOT NULL, days_count INT NOT NULL, comment VARCHAR(255) DEFAULT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, updated_at DATETIME DEFAULT NULL, employee_id INT NOT NULL, absence_type_id INT NOT NULL, INDEX IDX_765AE0C98C03F15C (employee_id), INDEX IDX_765AE0C9CCAA91B (absence_type_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE decision (id INT AUTO_INCREMENT NOT NULL, outcome VARCHAR(20) NOT NULL, comment VARCHAR(255) DEFAULT NULL, decided_at DATETIME NOT NULL, absence_id INT NOT NULL, decided_by_id INT NOT NULL, INDEX IDX_84ACBE482DFF238F (absence_id), INDEX IDX_84ACBE48E26B496B (decided_by_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE absence ADD CONSTRAINT FK_765AE0C98C03F15C FOREIGN KEY (employee_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE absence ADD CONSTRAINT FK_765AE0C9CCAA91B FOREIGN KEY (absence_type_id) REFERENCES absence_type (id)');
        $this->addSql('ALTER TABLE decision ADD CONSTRAINT FK_84ACBE482DFF238F FOREIGN KEY (absence_id) REFERENCES absence (id)');
        $this->addSql('ALTER TABLE decision ADD CONSTRAINT FK_84ACBE48E26B496B FOREIGN KEY (decided_by_id) REFERENCES `user` (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE absence DROP FOREIGN KEY FK_765AE0C98C03F15C');
        $this->addSql('ALTER TABLE absence DROP FOREIGN KEY FK_765AE0C9CCAA91B');
        $this->addSql('ALTER TABLE decision DROP FOREIGN KEY FK_84ACBE482DFF238F');
        $this->addSql('ALTER TABLE decision DROP FOREIGN KEY FK_84ACBE48E26B496B');
        $this->addSql('DROP TABLE absence');
        $this->addSql('DROP TABLE decision');
    }
}
