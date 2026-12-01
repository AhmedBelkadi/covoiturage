<?php

namespace App\Tests\Functional;

use App\Entity\Booking;
use App\Entity\Review;

class ReviewFlowTest extends DemoDataWebTestCase
{
    public function testTheDriverReviewsAPassengerOnlyOnce(): void
    {
        // In the demo data, Karim has not yet rated Youssef for last week's trip.
        $booking = $this->completedBooking('youssef');
        $page = '/reservations/'.$booking->getId().'/avis';
        $back = '/conducteur/trajets/'.$booking->getTrip()->getId();

        $this->client->loginUser($this->user('karim'));
        $this->client->request('GET', $page);
        $this->client->submitForm('Publier mon avis', ['form[rating]' => '4', 'form[comment]' => 'Passager ponctuel.']);

        self::assertResponseRedirects($back);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-success', 'votre avis est publié');

        $this->client->request('GET', $page);
        self::assertResponseRedirects($back);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-error', 'déjà donné votre avis');
    }

    public function testNoReviewBeforeTheTripIsDone(): void
    {
        $upcoming = null;
        foreach ($this->entityManager()->getRepository(Booking::class)->findBy(['passenger' => $this->user('amina')]) as $booking) {
            if (!$booking->isReviewable()) {
                $upcoming = $booking;
            }
        }
        self::assertNotNull($upcoming);

        $this->client->loginUser($this->user('amina'));
        $this->client->request('GET', '/reservations/'.$upcoming->getId().'/avis');

        self::assertResponseRedirects('/mes-reservations');
        $this->client->followRedirect();
        self::assertSelectorTextContains('.flash-error', 'uniquement après un trajet effectué');
    }

    public function testAStrangerCannotReview(): void
    {
        $id = $this->completedBooking('amina')->getId();

        $this->client->loginUser($this->user('nadia'));
        $this->client->request('GET', '/reservations/'.$id.'/avis');

        self::assertResponseStatusCodeSame(404);
    }

    public function testAPassengerConfirmsAnArrivedTripThenReviewsTheDriver(): void
    {
        $this->client->loginUser($this->user('nadia'));
        $crawler = $this->client->request('GET', '/mes-reservations');

        $this->client->submit($crawler->selectButton('Confirmer le trajet effectué')->form());
        self::assertResponseRedirects('/mes-reservations');
        $this->client->followRedirect();

        $this->client->clickLink('Noter le conducteur');
        $this->client->submitForm('Publier mon avis', ['form[rating]' => '5']);
        self::assertResponseRedirects('/mes-reservations');

        $this->entityManager()->clear();
        $review = $this->findOne(Review::class, ['author' => $this->user('nadia')]);
        self::assertSame($this->user('hicham'), $review->getTarget());
    }

    public function testAPublicProfileShowsMarksButNoContactDetails(): void
    {
        $this->client->request('GET', '/membres/'.$this->user('karim')->getId());

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('main', '4,5/5');
        self::assertSelectorTextContains('main', 'Conducteur ponctuel et prudent.');
        self::assertSelectorTextNotContains('body', 'karim@covoiturage.test');
    }

    private function completedBooking(string $passenger): Booking
    {
        foreach ($this->entityManager()->getRepository(Booking::class)->findBy(['passenger' => $this->user($passenger)]) as $booking) {
            if ($booking->isReviewable()) {
                return $booking;
            }
        }

        self::fail('Missing demo data: a completed trip of '.$passenger);
    }
}
