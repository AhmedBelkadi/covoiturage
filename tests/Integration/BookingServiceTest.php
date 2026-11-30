<?php

namespace App\Tests\Integration;

use App\Entity\City;
use App\Entity\Trip;
use App\Entity\User;
use App\Entity\Vehicle;
use App\Exception\NotEnoughSeatsException;
use App\Service\BookingService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Process\Process;

/**
 * Runs against the real MySQL test database.
 */
final class BookingServiceTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private BookingService $service;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
        $this->service = new BookingService($this->entityManager);

        $connection = $this->entityManager->getConnection();
        // Safety net: never empty the development database.
        self::assertStringEndsWith('_test', (string) $connection->getDatabase());

        foreach (['review', 'booking', 'trip_leg', 'trip_stop', 'trip', 'vehicle', 'city', 'app_user'] as $table) {
            $connection->executeStatement('DELETE FROM '.$table);
        }
    }

    public function testSeatsAreTakenOnlyOnTheLegsTravelled(): void
    {
        $trip = $this->createTrip(seats: 3);
        $passenger = $this->createUser('amina');

        $this->service->book($passenger, $trip->getStops()->get(0), $trip->getStops()->get(1), 2);

        self::assertSame([2, 0], $this->seatsTaken($trip));
        self::assertSame(2, $trip->getLegs()->first()->getSeatsTaken());
    }

    public function testSeatFreedAtAStopCanBeSoldAgain(): void
    {
        $trip = $this->createTrip(seats: 1);
        $first = $this->createUser('amina');
        $second = $this->createUser('youssef');

        $this->service->book($first, $trip->getStops()->get(0), $trip->getStops()->get(1), 1);
        $this->service->book($second, $trip->getStops()->get(1), $trip->getStops()->get(2), 1);

        self::assertSame([1, 1], $this->seatsTaken($trip));
    }

    public function testOneFullLegCancelsTheWholeBooking(): void
    {
        $trip = $this->createTrip(seats: 1);
        $first = $this->createUser('amina');
        $second = $this->createUser('youssef');
        $this->service->book($first, $trip->getStops()->get(1), $trip->getStops()->get(2), 1);

        try {
            $this->service->book($second, $trip->getStops()->get(0), $trip->getStops()->get(2), 1);
            self::fail('The second booking should have been refused.');
        } catch (NotEnoughSeatsException) {
        }

        // The first leg was free, but nothing must remain from the refused booking.
        self::assertSame([0, 1], $this->seatsTaken($trip));
        self::assertSame(1, $this->countBookings());
    }

    public function testCannotBookAfterDeparture(): void
    {
        $trip = $this->createTrip(seats: 3);
        $passenger = $this->createUser('amina');

        $this->expectException(\DomainException::class);

        $this->service->book($passenger, $trip->getStops()->get(0), $trip->getStops()->get(1), 1, new \DateTimeImmutable('+1 month'));
    }

    public function testOnlyOneOfEightSimultaneousBuyersGetsTheLastSeat(): void
    {
        $trip = $this->createTrip(seats: 1);
        $passengers = [];
        for ($i = 1; $i <= 8; ++$i) {
            $passengers[] = $this->createUser('passenger'.$i);
        }

        $startAt = (string) (microtime(true) + 3);
        $processes = [];
        foreach ($passengers as $passenger) {
            $process = new Process(
                [\PHP_BINARY, \dirname(__DIR__).'/Support/book.php', (string) $passenger->getId(), (string) $trip->getId(), $startAt],
                env: ['APP_ENV' => 'test'],
            );
            $process->start();
            $processes[] = $process;
        }

        $exitCodes = [];
        $output = '';
        foreach ($processes as $process) {
            $exitCodes[] = $process->wait();
            $output .= $process->getOutput().$process->getErrorOutput();
        }
        sort($exitCodes);

        self::assertSame([0, 2, 2, 2, 2, 2, 2, 2], $exitCodes, $output);
        self::assertSame([1, 1], $this->seatsTaken($trip));
        self::assertSame(1, $this->countBookings());
    }

    /** Agadir → Marrakech → Casablanca, leaving in two days. */
    private function createTrip(int $seats): Trip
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

    private function createUser(string $name): User
    {
        $user = (new User())->setEmail($name.'@test.local')->setPassword('not-used')->setFirstName($name)->setLastName('Test');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    /** @return list<int> seats taken on each leg, read from the database */
    private function seatsTaken(Trip $trip): array
    {
        return array_map('intval', $this->entityManager->getConnection()->fetchFirstColumn(
            'SELECT seats_taken FROM trip_leg WHERE trip_id = ? ORDER BY position',
            [$trip->getId()],
        ));
    }

    private function countBookings(): int
    {
        return (int) $this->entityManager->getConnection()->fetchOne('SELECT COUNT(*) FROM booking');
    }
}
