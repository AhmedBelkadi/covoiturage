<?php

namespace App\Tests\Functional;

use App\Entity\City;

class TripSearchTest extends DemoDataWebTestCase
{
    public function testATripIsFoundFromAnIntermediateStop(): void
    {
        $crawler = $this->client->request('GET', '/');
        // submitForm() would force a POST: form() keeps the method written in the page.
        $this->client->submit($crawler->selectButton('Rechercher')->form([
            'from' => $this->cityId('Marrakech'),
            'to' => $this->cityId('Casablanca'),
            'date' => $this->inDays(1),
        ]));

        self::assertResponseIsSuccessful();
        self::assertCount(1, $this->client->getCrawler()->filter('.item'));
        self::assertSelectorTextContains('.item', 'Karim');
        self::assertSelectorTextContains('.item', '90 DH');
        self::assertSelectorTextContains('.item', '4,5/5');
        // 3 seats, 2 of them taken between Marrakech and Casablanca.
        self::assertSelectorTextContains('.item', '1 place restante');
    }

    public function testTheOppositeDirectionIsNotProposed(): void
    {
        $this->search('Casablanca', 'Marrakech', 1);

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.item');
        self::assertSelectorTextContains('main', 'Aucun trajet');
    }

    public function testCancelledTripsAreHidden(): void
    {
        $this->search('Agadir', 'Essaouira', 6);

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('.item');
    }

    public function testDepartureAndArrivalMustDiffer(): void
    {
        $this->search('Agadir', 'Agadir', 1);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'doivent être différents');
    }

    private function search(string $from, string $to, int $days): void
    {
        $this->client->request('GET', '/trajets', [
            'from' => $this->cityId($from),
            'to' => $this->cityId($to),
            'date' => $this->inDays($days),
        ]);
    }

    private function cityId(string $name): string
    {
        return (string) $this->findOne(City::class, ['name' => $name])->getId();
    }

    private function inDays(int $days): string
    {
        return (new \DateTimeImmutable(sprintf('today +%d days', $days)))->format('Y-m-d');
    }
}
