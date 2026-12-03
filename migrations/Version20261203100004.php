<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261203100004 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE leave_balance (id INT AUTO_INCREMENT NOT NULL, year SMALLINT NOT NULL, acquired INT NOT NULL, taken INT NOT NULL, user_id INT NOT NULL, absence_type_id INT NOT NULL, UNIQUE INDEX UNIQ_EAAB6719A76ED395CCAA91BBB827337 (user_id, absence_type_id, year), INDEX IDX_EAAB6719A76ED395 (user_id), INDEX IDX_EAAB6719CCAA91B (absence_type_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE leave_balance ADD CONSTRAINT FK_EAAB6719A76ED395 FOREIGN KEY (user_id) REFERENCES `user` (id)');
        $this->addSql('ALTER TABLE leave_balance ADD CONSTRAINT FK_EAAB6719CCAA91B FOREIGN KEY (absence_type_id) REFERENCES absence_type (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE leave_balance DROP FOREIGN KEY FK_EAAB6719A76ED395');
        $this->addSql('ALTER TABLE leave_balance DROP FOREIGN KEY FK_EAAB6719CCAA91B');
        $this->addSql('DROP TABLE leave_balance');
    }
}
