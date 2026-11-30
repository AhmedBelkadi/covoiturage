<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20261130221104 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE trip (id INT AUTO_INCREMENT NOT NULL, seats_offered SMALLINT NOT NULL, status VARCHAR(20) NOT NULL, created_at DATETIME NOT NULL, driver_id INT NOT NULL, vehicle_id INT NOT NULL, INDEX idx_trip_status (status), INDEX IDX_7656F53BC3423909 (driver_id), INDEX IDX_7656F53B545317D1 (vehicle_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE trip_leg (id INT AUTO_INCREMENT NOT NULL, position SMALLINT NOT NULL, price_cents INT NOT NULL, seats_offered SMALLINT NOT NULL, seats_taken SMALLINT NOT NULL, trip_id INT NOT NULL, UNIQUE INDEX uniq_trip_leg_position (trip_id, position), INDEX IDX_F91979F5A5BC2E0E (trip_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('CREATE TABLE trip_stop (id INT AUTO_INCREMENT NOT NULL, position SMALLINT NOT NULL, scheduled_at DATETIME NOT NULL, trip_id INT NOT NULL, city_id INT NOT NULL, INDEX idx_trip_stop_search (city_id, scheduled_at), UNIQUE INDEX uniq_trip_stop_position (trip_id, position), UNIQUE INDEX uniq_trip_stop_city (trip_id, city_id), INDEX IDX_926E85DDA5BC2E0E (trip_id), INDEX IDX_926E85DD8BAC62AF (city_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4');
        $this->addSql('ALTER TABLE trip ADD CONSTRAINT FK_7656F53BC3423909 FOREIGN KEY (driver_id) REFERENCES app_user (id)');
        $this->addSql('ALTER TABLE trip ADD CONSTRAINT FK_7656F53B545317D1 FOREIGN KEY (vehicle_id) REFERENCES vehicle (id)');
        $this->addSql('ALTER TABLE trip_leg ADD CONSTRAINT FK_F91979F5A5BC2E0E FOREIGN KEY (trip_id) REFERENCES trip (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE trip_stop ADD CONSTRAINT FK_926E85DDA5BC2E0E FOREIGN KEY (trip_id) REFERENCES trip (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE trip_stop ADD CONSTRAINT FK_926E85DD8BAC62AF FOREIGN KEY (city_id) REFERENCES city (id)');
        $this->addSql('ALTER TABLE trip_leg ADD CONSTRAINT chk_trip_leg_seats CHECK (seats_taken >= 0 AND seats_taken <= seats_offered)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE trip DROP FOREIGN KEY FK_7656F53BC3423909');
        $this->addSql('ALTER TABLE trip DROP FOREIGN KEY FK_7656F53B545317D1');
        $this->addSql('ALTER TABLE trip_leg DROP FOREIGN KEY FK_F91979F5A5BC2E0E');
        $this->addSql('ALTER TABLE trip_stop DROP FOREIGN KEY FK_926E85DDA5BC2E0E');
        $this->addSql('ALTER TABLE trip_stop DROP FOREIGN KEY FK_926E85DD8BAC62AF');
        $this->addSql('DROP TABLE trip');
        $this->addSql('DROP TABLE trip_leg');
        $this->addSql('DROP TABLE trip_stop');
    }
}
