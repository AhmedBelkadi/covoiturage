<?php

namespace App\Tests\Entity;

use App\Entity\Booking;
use App\Entity\User;
use App\Enum\BookingStatus;
use App\Enum\CancelledBy;
use PHPUnit\Framework\TestCase;

/**
 * The trip leaves on 2026-12-05 at 08:00 and one seat costs 170 DH.
 */
final class CancellationTest extends TestCase
{
    use BuildsTrips;

    private Booking $booking;

    protected function setUp(): void
    {
        $trip = $this->buildTrip(new User());
        $this->booking = new Booking(new User(), $trip->getStops()->first(), $trip->getStops()->last(), 1);
    }

    public function testPassengerGetsEverythingBackADayBefore(): void
    {
        $this->booking->cancel(CancelledBy::Passenger, new \DateTimeImmutable('2026-12-04 08:00'));

        self::assertSame(17000, $this->booking->getRefundCents());
        self::assertSame(BookingStatus::Cancelled, $this->booking->getStatus());
    }

    public function testPassengerGetsHalfBetweenADayAndTwoHoursBefore(): void
    {
        $this->booking->cancel(CancelledBy::Passenger, new \DateTimeImmutable('2026-12-05 05:00'));

        self::assertSame(8500, $this->booking->getRefundCents());
    }

    public function testPassengerGetsNothingInTheLastTwoHours(): void
    {
        $this->booking->cancel(CancelledBy::Passenger, new \DateTimeImmutable('2026-12-05 07:00'));

        self::assertSame(0, $this->booking->getRefundCents());
    }

    public function testTheRefundCanBeShownBeforeCancelling(): void
    {
        $now = new \DateTimeImmutable('2026-12-05 05:00');

        self::assertTrue($this->booking->isCancellable($now));
        self::assertSame(8500, $this->booking->passengerRefundCents($now));
        self::assertSame(BookingStatus::Confirmed, $this->booking->getStatus());
        self::assertFalse($this->booking->isCancellable(new \DateTimeImmutable('2026-12-05 08:00')));
    }

    public function testDriverCancellationAlwaysRefundsEverything(): void
    {
        $this->booking->cancel(CancelledBy::Driver, new \DateTimeImmutable('2026-12-05 07:00'));

        self::assertSame(17000, $this->booking->getRefundCents());
    }

    public function testCannotCancelAfterDeparture(): void
    {
        $this->expectException(\DomainException::class);

        $this->booking->cancel(CancelledBy::Passenger, new \DateTimeImmutable('2026-12-05 09:00'));
    }

    public function testCannotCancelTwice(): void
    {
        $this->booking->cancel(CancelledBy::Passenger, new \DateTimeImmutable('2026-12-01'));

        $this->expectException(\DomainException::class);

        $this->booking->cancel(CancelledBy::Passenger, new \DateTimeImmutable('2026-12-01'));
    }
}
