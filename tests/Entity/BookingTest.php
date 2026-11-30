<?php

namespace App\Tests\Entity;

use App\Entity\Booking;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

final class BookingTest extends TestCase
{
    use BuildsTrips;

    public function testFullTripPriceIsTheSumOfItsLegs(): void
    {
        $trip = $this->buildTrip(new User());

        $booking = new Booking(new User(), $trip->getStops()->first(), $trip->getStops()->last(), 2);

        self::assertSame(17000, $booking->getUnitPriceCents());
        self::assertSame(34000, $booking->getTotalPriceCents());
    }

    public function testPortionPriceOnlyCountsTheLegsTravelled(): void
    {
        $trip = $this->buildTrip(new User());

        $booking = new Booking(new User(), $trip->getStops()->get(1), $trip->getStops()->last(), 1);

        self::assertSame(9000, $booking->getUnitPriceCents());
    }

    public function testCannotTravelBackwards(): void
    {
        $trip = $this->buildTrip(new User());

        $this->expectException(\DomainException::class);

        new Booking(new User(), $trip->getStops()->last(), $trip->getStops()->first(), 1);
    }

    public function testStopsMustBelongToTheSameTrip(): void
    {
        $first = $this->buildTrip(new User());
        $second = $this->buildTrip(new User());

        $this->expectException(\DomainException::class);

        new Booking(new User(), $first->getStops()->first(), $second->getStops()->last(), 1);
    }

    public function testDriverCannotBookTheirOwnTrip(): void
    {
        $driver = new User();
        $trip = $this->buildTrip($driver);

        $this->expectException(\DomainException::class);

        new Booking($driver, $trip->getStops()->first(), $trip->getStops()->last(), 1);
    }

    public function testCompletedTripCannotBeBooked(): void
    {
        $trip = $this->buildTrip(new User());
        $trip->complete(new \DateTimeImmutable('2026-12-06'));

        $this->expectException(\DomainException::class);

        new Booking(new User(), $trip->getStops()->first(), $trip->getStops()->last(), 1);
    }
}
