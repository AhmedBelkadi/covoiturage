<?php

namespace App\Tests\Functional;

use App\Entity\City;
use App\Entity\Trip;

class MapAndPriceTest extends DemoDataWebTestCase
{
    public function testATripPageShowsTheMapAndTheRoadDistance(): void
    {
        $taroudant = $this->findOne(City::class, ['name' => 'Taroudant']);
        $trip = $this->entityManager()->getRepository(Trip::class)->search(
            $this->findOne(City::class, ['name' => 'Agadir']),
            $taroudant,
            new \DateTimeImmutable('tomorrow'),
            new \DateTimeImmutable(),
        )[0];

        $this->client->request('GET', sprintf('/trajets/%d/0-1', $trip->getId()));

        self::assertSelectorExists('[data-controller="map"][data-map-line-value]');
        self::assertSelectorTextContains('main', 'Distance par la route : 100 km');
        self::assertSelectorExists('a[href="https://www.openstreetmap.org/copyright"]');
    }

    public function testADriverGetsASuggestedPriceWithoutPublishing(): void
    {
        $this->client->loginUser($this->user('karim'));
        $before = $this->entityManager()->getRepository(Trip::class)->count([]);
        $this->client->request('GET', '/conducteur/publier');

        // Only the cities are needed to ask for a price.
        $crawler = $this->client->submitForm('Proposer un prix', [
            'trip_draft[departure][city]' => $this->cityId('Agadir'),
            'trip_draft[via][0][city]' => $this->cityId('Essaouira'),
            'trip_draft[arrival][city]' => $this->cityId('Safi'),
        ]);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Agadir → Essaouira : 100 km');
        self::assertSelectorExists('[data-controller="map"]');

        // 100 km × 0.35 DH, written in the form the driver will publish.
        $form = $crawler->selectButton('Publier le trajet')->form();
        self::assertSame(35.0, (float) $form['trip_draft[via][0][price]']->getValue());
        self::assertSame(35.0, (float) $form['trip_draft[arrival][price]']->getValue());
        self::assertSame($before, $this->entityManager()->getRepository(Trip::class)->count([]));
    }

    public function testAPriceNeedsTheCities(): void
    {
        $this->client->loginUser($this->user('karim'));
        $this->client->request('GET', '/conducteur/publier');
        $this->client->submitForm('Proposer un prix', ['trip_draft[departure][city]' => $this->cityId('Agadir')]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'Choisissez les villes');
    }

    private function cityId(string $name): string
    {
        return (string) $this->findOne(City::class, ['name' => $name])->getId();
    }
}
