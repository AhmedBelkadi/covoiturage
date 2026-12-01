<?php

namespace App\Tests\Integration;

use App\Entity\City;
use App\Entity\TripLeg;
use App\Entity\User;
use App\Entity\Vehicle;
use App\Publishing\TripDraft;
use App\Service\TripPublisher;

final class TripPublisherTest extends DatabaseTestCase
{
    public function testTheRouteIsSavedWithPricesInCentimes(): void
    {
        [$driver, $draft] = $this->draftLeaving('+3 days');

        $trip = (new TripPublisher($this->entityManager))->publish($driver, $draft);

        self::assertNotNull($trip->getId());
        self::assertSame('Agadir → Marrakech → Casablanca', $trip->getItinerary());
        self::assertSame(
            [8000, 9050],
            array_map(static fn (TripLeg $leg): int => $leg->getPriceCents(), $trip->getLegs()->toArray()),
        );
    }

    public function testADepartureInThePastIsRefused(): void
    {
        [$driver, $draft] = $this->draftLeaving('-1 day');

        try {
            (new TripPublisher($this->entityManager))->publish($driver, $draft);
            self::fail('The trip should have been refused.');
        } catch (\DomainException) {
        }

        self::assertSame(0, (int) $this->entityManager->getConnection()->fetchOne('SELECT COUNT(*) FROM trip'));
    }

    /** @return array{User, TripDraft} */
    private function draftLeaving(string $when): array
    {
        $driver = $this->createUser('driver');
        $vehicle = (new Vehicle())->setOwner($driver)->setBrand('Dacia')->setModel('Logan')->setPlateNumber('TEST-1')->setSeats(4);
        $this->entityManager->persist($vehicle);

        $departure = new \DateTimeImmutable($when);
        $draft = new TripDraft();
        $draft->vehicle = $vehicle;
        $draft->seats = 3;

        $route = [[$draft->departure, 'Agadir', null], [$draft->via[0], 'Marrakech', 80.0], [$draft->arrival, 'Casablanca', 90.5]];

        foreach ($route as $index => [$stop, $name, $price]) {
            $stop->city = (new City())->setName($name)->setLatitude(0)->setLongitude(0);
            $stop->scheduledAt = $departure->modify(sprintf('+%d hours', 3 * $index));
            $stop->price = $price;
            $this->entityManager->persist($stop->city);
        }

        $this->entityManager->flush();

        return [$driver, $draft];
    }
}
