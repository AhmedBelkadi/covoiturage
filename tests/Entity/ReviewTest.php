<?php

namespace App\Tests\Entity;

use App\Entity\Booking;
use App\Entity\Review;
use App\Entity\Trip;
use App\Entity\User;
use App\Rating\RatingSummary;
use PHPUnit\Framework\TestCase;

final class ReviewTest extends TestCase
{
    use BuildsTrips;

    private User $driver;
    private User $passenger;
    private Trip $trip;
    private Booking $booking;

    protected function setUp(): void
    {
        $this->driver = new User();
        $this->passenger = new User();
        $this->trip = $this->buildTrip($this->driver);
        $this->booking = new Booking($this->passenger, $this->trip->getStops()->first(), $this->trip->getStops()->last(), 1);
    }

    public function testNoReviewBeforeTheTripIsDone(): void
    {
        $this->expectException(\DomainException::class);

        new Review($this->booking, $this->passenger, 5);
    }

    public function testTripCannotBeCompletedBeforeArrival(): void
    {
        $this->expectException(\DomainException::class);

        $this->trip->complete(new \DateTimeImmutable('2026-12-05 12:00'));
    }

    public function testPassengerAndDriverRateEachOther(): void
    {
        $this->trip->complete(new \DateTimeImmutable('2026-12-06'));

        $fromPassenger = new Review($this->booking, $this->passenger, 5);
        $fromDriver = new Review($this->booking, $this->driver, 4);

        self::assertSame($this->driver, $fromPassenger->getTarget());
        self::assertSame($this->passenger, $fromDriver->getTarget());
    }

    public function testRatingsAreAveraged(): void
    {
        $this->trip->complete(new \DateTimeImmutable('2026-12-06'));

        $summary = RatingSummary::of([
            new Review($this->booking, $this->passenger, 5),
            new Review($this->booking, $this->driver, 4),
        ]);

        self::assertSame(2, $summary->count);
        self::assertSame(4.5, $summary->average);
        self::assertNull(RatingSummary::of([])->average);
    }

    public function testStrangerCannotReview(): void
    {
        $this->trip->complete(new \DateTimeImmutable('2026-12-06'));

        $this->expectException(\DomainException::class);

        new Review($this->booking, new User(), 5);
    }

    public function testRatingMustBeBetweenOneAndFive(): void
    {
        $this->trip->complete(new \DateTimeImmutable('2026-12-06'));

        $this->expectException(\DomainException::class);

        new Review($this->booking, $this->passenger, 6);
    }
}
