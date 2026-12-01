<?php

namespace App\Tests\Integration;

use App\Enum\BookingStatus;
use App\Service\BookingService;
use App\Service\CancellationService;

final class CancellationServiceTest extends DatabaseTestCase
{
    private BookingService $bookings;
    private CancellationService $cancellations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->bookings = new BookingService($this->entityManager);
        $this->cancellations = new CancellationService($this->entityManager);
    }

    public function testCancellingFreesTheSeatForSomeoneElse(): void
    {
        $trip = $this->createTrip(seats: 1);
        $amina = $this->createUser('amina');
        $youssef = $this->createUser('youssef');
        $booking = $this->bookings->book($amina, $trip->getStops()->get(0), $trip->getStops()->get(2), 1);

        $this->cancellations->cancelByPassenger($booking, $amina);

        self::assertSame([0, 0], $this->seatsTaken($trip));
        self::assertSame(BookingStatus::Cancelled, $booking->getStatus());

        $this->bookings->book($youssef, $trip->getStops()->get(0), $trip->getStops()->get(2), 1);

        self::assertSame([1, 1], $this->seatsTaken($trip));
    }

    public function testAPassengerCanBookAgainAfterCancelling(): void
    {
        $trip = $this->createTrip(seats: 3);
        $amina = $this->createUser('amina');
        $first = $this->bookings->book($amina, $trip->getStops()->get(0), $trip->getStops()->get(2), 1);
        $this->cancellations->cancelByPassenger($first, $amina);

        $this->bookings->book($amina, $trip->getStops()->get(0), $trip->getStops()->get(2), 2);

        self::assertSame([2, 2], $this->seatsTaken($trip));
    }

    public function testSeatsAreNotReleasedTwice(): void
    {
        $trip = $this->createTrip(seats: 3);
        $amina = $this->createUser('amina');
        $booking = $this->bookings->book($amina, $trip->getStops()->get(0), $trip->getStops()->get(2), 2);
        $this->cancellations->cancelByPassenger($booking, $amina);

        try {
            $this->cancellations->cancelByPassenger($booking, $amina);
            self::fail('The second cancellation should have been refused.');
        } catch (\DomainException) {
        }

        self::assertSame([0, 0], $this->seatsTaken($trip));
    }

    public function testNobodyElseCanCancelABooking(): void
    {
        $trip = $this->createTrip(seats: 3);
        $amina = $this->createUser('amina');
        $stranger = $this->createUser('stranger');
        $booking = $this->bookings->book($amina, $trip->getStops()->get(0), $trip->getStops()->get(1), 1);

        $this->expectException(\DomainException::class);

        $this->cancellations->cancelByPassenger($booking, $stranger);
    }

    public function testDriverCancellationRefundsEveryPassengerInFull(): void
    {
        $trip = $this->createTrip(seats: 3);
        $first = $this->bookings->book($this->createUser('amina'), $trip->getStops()->get(0), $trip->getStops()->get(2), 1);
        $second = $this->bookings->book($this->createUser('youssef'), $trip->getStops()->get(1), $trip->getStops()->get(2), 2);

        $this->cancellations->cancelByDriver($trip, $trip->getDriver());

        self::assertSame(17000, $first->getRefundCents());
        self::assertSame(18000, $second->getRefundCents());
        self::assertSame([0, 0], $this->seatsTaken($trip));
        self::assertSame('cancelled', $this->entityManager->getConnection()->fetchOne('SELECT status FROM trip WHERE id = ?', [$trip->getId()]));
    }
}
