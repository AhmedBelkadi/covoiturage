<?php

namespace App\Tests\Functional;

use App\Entity\Booking;
use App\Entity\City;
use App\Entity\Trip;
use App\Entity\TripLeg;
use App\Entity\Vehicle;
use App\Enum\BookingStatus;
use App\Enum\TripStatus;

class DriverSpaceTest extends DemoDataWebTestCase
{
    public function testADriverPublishesATripWithAnIntermediateStop(): void
    {
        $this->client->loginUser($this->user('karim'));
        $this->client->request('GET', '/conducteur/publier');
        $this->client->submitForm('Publier le trajet', $this->draft());

        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Agadir → Essaouira → Safi');

        $this->entityManager()->clear();
        $trip = $this->entityManager()->getRepository(Trip::class)->findOneBy(['driver' => $this->user('karim')], ['id' => 'DESC']);
        self::assertSame(2, $trip->getSeatsOffered());
        self::assertSame(
            [6000, 5050],
            array_map(static fn (TripLeg $leg): int => $leg->getPriceCents(), $trip->getLegs()->toArray()),
        );
    }

    public function testADepartureInThePastIsRefused(): void
    {
        $this->client->loginUser($this->user('karim'));
        $this->client->request('GET', '/conducteur/publier');
        $this->client->submitForm('Publier le trajet', $this->draft(days: -2));

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'Le départ doit être dans le futur');
    }

    public function testAnUnfinishedStopIsRefused(): void
    {
        $this->client->loginUser($this->user('karim'));
        $before = $this->countTripsOf('karim');

        $this->client->request('GET', '/conducteur/publier');
        $this->client->submitForm('Publier le trajet', ['trip_draft[via][0][price]' => ''] + $this->draft());

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main', 'Indiquez le prix');
        self::assertSame($before, $this->countTripsOf('karim'));
    }

    public function testAMemberAddsACarBeforePublishing(): void
    {
        $this->client->loginUser($this->user('amina'));
        $this->client->request('GET', '/conducteur/publier');
        self::assertResponseRedirects('/conducteur/vehicules');

        $this->client->followRedirect();
        $this->client->submitForm('Ajouter', [
            'vehicle[brand]' => 'Fiat',
            'vehicle[model]' => 'Tipo',
            'vehicle[plateNumber]' => '45678-E-33',
            'vehicle[seats]' => '4',
        ]);

        self::assertResponseRedirects('/conducteur/vehicules');
        $this->client->request('GET', '/conducteur/publier');
        self::assertResponseIsSuccessful();
    }

    public function testTheDriverSeesTripsAndPassengers(): void
    {
        $this->client->loginUser($this->user('karim'));

        $this->client->request('GET', '/conducteur');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', 'Historique');
        self::assertSelectorTextContains('main', 'Agadir → Marrakech → Casablanca');

        $this->client->request('GET', '/conducteur/trajets/'.$this->northTrip()->getId());
        self::assertSelectorTextContains('main', 'Amina Tazi');
        self::assertSelectorTextContains('main', 'Youssef Amrani');
    }

    public function testAnotherMemberCannotSeeOrCancelTheTrip(): void
    {
        $id = $this->northTrip()->getId();
        $this->client->loginUser($this->user('salma'));

        $this->client->request('GET', '/conducteur/trajets/'.$id);
        self::assertResponseStatusCodeSame(404);

        $this->client->request('POST', '/conducteur/trajets/'.$id.'/annuler', ['_token' => 'csrf-token'], [], [
            'HTTP_ORIGIN' => 'http://localhost',
        ]);
        self::assertResponseStatusCodeSame(404);

        $this->entityManager()->clear();
        self::assertSame(TripStatus::Published, $this->findOne(Trip::class, ['id' => $id])->getStatus());
    }

    public function testCancellingATripRefundsEveryPassengerInFull(): void
    {
        $id = $this->northTrip()->getId();
        $this->client->loginUser($this->user('karim'));
        $crawler = $this->client->request('GET', '/conducteur/trajets/'.$id);

        $this->client->submit($crawler->selectButton('Annuler le trajet')->form());

        self::assertResponseRedirects('/conducteur/trajets/'.$id);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-success', 'Trajet annulé');

        $this->entityManager()->clear();
        $bookings = $this->entityManager()->getRepository(Booking::class)->findBy(['trip' => $id]);
        self::assertCount(2, $bookings);

        foreach ($bookings as $booking) {
            self::assertSame(BookingStatus::Cancelled, $booking->getStatus());
            self::assertSame($booking->getTotalPriceCents(), $booking->getRefundCents());
        }
    }

    /** Karim's trip of tomorrow, booked by Amina and Youssef. */
    private function northTrip(): Trip
    {
        $trips = $this->entityManager()->getRepository(Trip::class)->search(
            $this->findOne(City::class, ['name' => 'Agadir']),
            $this->findOne(City::class, ['name' => 'Casablanca']),
            new \DateTimeImmutable('tomorrow'),
            new \DateTimeImmutable(),
        );
        self::assertCount(1, $trips);

        return $trips[0];
    }

    /** @return array<string, string> a valid publication form, leaving in $days days */
    private function draft(int $days = 10): array
    {
        $day = (new \DateTimeImmutable(sprintf('today %+d days', $days)))->format('Y-m-d');
        $vehicle = $this->findOne(Vehicle::class, ['owner' => $this->user('karim')]);

        return [
            'trip_draft[vehicle]' => (string) $vehicle->getId(),
            'trip_draft[seats]' => '2',
            'trip_draft[departure][city]' => $this->cityId('Agadir'),
            'trip_draft[departure][scheduledAt]' => $day.'T08:00',
            'trip_draft[via][0][city]' => $this->cityId('Essaouira'),
            'trip_draft[via][0][scheduledAt]' => $day.'T11:00',
            'trip_draft[via][0][price]' => '60',
            'trip_draft[arrival][city]' => $this->cityId('Safi'),
            'trip_draft[arrival][scheduledAt]' => $day.'T13:00',
            'trip_draft[arrival][price]' => '50.50',
        ];
    }

    private function cityId(string $name): string
    {
        return (string) $this->findOne(City::class, ['name' => $name])->getId();
    }

    private function countTripsOf(string $login): int
    {
        return $this->entityManager()->getRepository(Trip::class)->count(['driver' => $this->user($login)]);
    }
}
