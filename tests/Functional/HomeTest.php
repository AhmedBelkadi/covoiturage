<?php

namespace App\Tests\Functional;

use App\Entity\Trip;
use App\Enum\TripStatus;

class HomeTest extends DemoDataWebTestCase
{
    public function testTheHomePageShowsTheNextDepartures(): void
    {
        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertCount(5, $crawler->filter('.departures .item'));
        // The next one in the demo data leaves tomorrow morning from Agadir.
        self::assertSelectorTextContains('.departures .item', 'Agadir → Marrakech → Casablanca');
    }

    public function testPastAndCancelledTripsAreNotDepartures(): void
    {
        $now = new \DateTimeImmutable();
        $departures = $this->entityManager()->getRepository(Trip::class)->findUpcoming($now, 50);

        // Demo data: six published trips ahead, one cancelled, three already gone.
        self::assertCount(6, $departures);

        $previous = $now;
        foreach ($departures as $trip) {
            self::assertSame(TripStatus::Published, $trip->getStatus());
            self::assertGreaterThanOrEqual($previous, $trip->getDepartureAt());
            $previous = $trip->getDepartureAt();
        }
    }
}
