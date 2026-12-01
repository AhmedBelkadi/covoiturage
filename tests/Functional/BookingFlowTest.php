<?php

namespace App\Tests\Functional;

use App\DataFixtures\AppFixtures;
use App\Entity\Booking;
use App\Entity\City;
use App\Entity\Trip;
use App\Entity\TripStop;
use App\Enum\BookingStatus;

class BookingFlowTest extends DemoDataWebTestCase
{
    public function testAVisitorLogsInAndComesBackToTheTrip(): void
    {
        $page = $this->eveningTripPage();

        $this->client->request('GET', $page);
        self::assertSelectorNotExists('form[name="form"]');
        $this->client->clickLink('Connectez-vous pour réserver');
        $this->client->followRedirect();

        $this->client->submitForm('Se connecter', [
            '_username' => 'omar@covoiturage.test',
            '_password' => AppFixtures::PASSWORD,
        ]);
        $this->client->followRedirect();

        self::assertResponseRedirects($page);
    }

    public function testAPassengerCanBookSeats(): void
    {
        $this->client->loginUser($this->user('omar'));
        $this->client->request('GET', $this->eveningTripPage());
        $this->client->submitForm('Réserver', ['form[seats]' => '2']);

        self::assertResponseRedirects('/mes-reservations');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-success', 'Réservation confirmée');
        self::assertSelectorTextContains('main', 'Agadir → Taroudant');

        $this->entityManager()->clear();
        // One seat was already taken in the demo data.
        self::assertSame(3, $this->eveningTrip()->getLegs()->first()->getSeatsTaken());
    }

    public function testNeitherTheDriverNorABookedPassengerGetsTheForm(): void
    {
        $page = $this->eveningTripPage();

        $this->client->loginUser($this->user('hicham'));
        $this->client->request('GET', $page);
        self::assertSelectorTextContains('main', 'C\'est votre trajet');
        self::assertSelectorNotExists('form[name="form"]');

        $this->client->loginUser($this->user('nadia'));
        $this->client->request('GET', $page);
        self::assertSelectorTextContains('main', 'Vous avez déjà réservé');
        self::assertSelectorNotExists('form[name="form"]');
    }

    public function testAPassengerCanCancelAndSeesTheRefund(): void
    {
        $fatima = $this->user('fatima');
        $this->client->loginUser($fatima);
        $crawler = $this->client->request('GET', '/mes-reservations');

        // The first upcoming booking leaves in two days: full refund of 100 DH.
        $this->client->submit($crawler->selectButton('Annuler')->form());

        self::assertResponseRedirects('/mes-reservations');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-success', '100 DH');

        $this->entityManager()->clear();
        $cancelled = $this->findOne(Booking::class, ['passenger' => $this->user('fatima'), 'status' => BookingStatus::Cancelled]);
        self::assertSame(10000, $cancelled->getRefundCents());
    }

    public function testNobodyCanCancelSomeoneElsesBooking(): void
    {
        $id = $this->findOne(Booking::class, ['passenger' => $this->user('fatima')])->getId();

        $this->client->loginUser($this->user('omar'));
        $this->client->request('POST', '/mes-reservations/'.$id.'/annuler', ['_token' => 'csrf-token'], [], [
            'HTTP_ORIGIN' => 'http://localhost',
        ]);

        self::assertResponseStatusCodeSame(404);
        $this->entityManager()->clear();
        self::assertSame(BookingStatus::Confirmed, $this->findOne(Booking::class, ['id' => $id])->getStatus());
    }

    /** Hicham's trip tomorrow evening: the only one going to Taroudant. */
    private function eveningTrip(): Trip
    {
        $taroudant = $this->findOne(City::class, ['name' => 'Taroudant']);

        return $this->findOne(TripStop::class, ['city' => $taroudant])->getTrip();
    }

    private function eveningTripPage(): string
    {
        return sprintf('/trajets/%d/0-1', $this->eveningTrip()->getId());
    }
}
