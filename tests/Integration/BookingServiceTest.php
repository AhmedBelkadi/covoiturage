<?php

namespace App\Tests\Integration;

use App\Exception\NotEnoughSeatsException;
use App\Service\BookingService;
use Symfony\Component\Process\Process;

final class BookingServiceTest extends DatabaseTestCase
{
    private BookingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new BookingService($this->entityManager);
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
}
