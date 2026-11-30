<?php

namespace App\Tests\Integration;

use App\Entity\City;
use App\Entity\Trip;
use App\Entity\User;
use App\Entity\Vehicle;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Base class for tests running against the real MySQL test database.
 */
abstract class DatabaseTestCase extends KernelTestCase
{
    protected EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();

        $connection = $this->entityManager->getConnection();
        // Safety net: never empty the development database.
        self::assertStringEndsWith('_test', (string) $connection->getDatabase());

        foreach (['review', 'booking', 'trip_leg', 'trip_stop', 'trip', 'vehicle', 'city', 'app_user'] as $table) {
            $connection->executeStatement('DELETE FROM '.$table);
        }
    }

    /** Agadir → Marrakech → Casablanca, leaving in two days. */
    protected function createTrip(int $seats): Trip
    {
        $driver = $this->createUser('driver');
        $vehicle = (new Vehicle())->setOwner($driver)->setBrand('Dacia')->setModel('Logan')->setPlateNumber('TEST-1')->setSeats(4);
        $this->entityManager->persist($vehicle);

        $trip = new Trip($driver, $vehicle, $seats);
        $departure = new \DateTimeImmutable('+2 days');

        foreach ([['Agadir', null], ['Marrakech', 8000], ['Casablanca', 9000]] as $index => [$name, $price]) {
            $city = (new City())->setName($name)->setLatitude(0)->setLongitude(0);
            $this->entityManager->persist($city);
            $trip->addStop($city, $departure->modify(sprintf('+%d hours', 3 * $index)), $price);
        }

        $this->entityManager->persist($trip);
        $this->entityManager->flush();

        return $trip;
    }

    protected function createUser(string $name): User
    {
        $user = (new User())->setEmail($name.'@test.local')->setPassword('not-used')->setFirstName($name)->setLastName('Test');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    /** @return list<int> seats taken on each leg, read from the database */
    protected function seatsTaken(Trip $trip): array
    {
        return array_map('intval', $this->entityManager->getConnection()->fetchFirstColumn(
            'SELECT seats_taken FROM trip_leg WHERE trip_id = ? ORDER BY position',
            [$trip->getId()],
        ));
    }

    protected function countBookings(): int
    {
        return (int) $this->entityManager->getConnection()->fetchOne('SELECT COUNT(*) FROM booking');
    }
}
