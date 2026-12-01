<?php

namespace App\Tests\Integration;

use App\Enum\TripStatus;
use App\Service\BookingService;
use App\Service\TripCompletionService;

final class TripCompletionServiceTest extends DatabaseTestCase
{
    public function testAPassengerCanConfirmAnArrivedTrip(): void
    {
        $trip = $this->createTrip(seats: 3);
        $passenger = $this->createUser('amina');
        (new BookingService($this->entityManager))->book($passenger, $trip->getStops()->get(0), $trip->getStops()->get(1), 1);

        (new TripCompletionService($this->entityManager))->complete($trip, $passenger, new \DateTimeImmutable('+1 week'));

        self::assertSame(TripStatus::Completed->value, $this->entityManager->getConnection()->fetchOne('SELECT status FROM trip WHERE id = ?', [$trip->getId()]));
    }

    public function testAStrangerCannotConfirmATrip(): void
    {
        $trip = $this->createTrip(seats: 3);
        $stranger = $this->createUser('stranger');

        $this->expectException(\DomainException::class);

        (new TripCompletionService($this->entityManager))->complete($trip, $stranger, new \DateTimeImmutable('+1 week'));
    }
}
