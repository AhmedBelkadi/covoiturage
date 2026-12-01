<?php

namespace App\Tests\Functional;

use App\Entity\Booking;
use App\Entity\City;
use App\Entity\Review;
use App\Entity\Trip;
use App\Entity\User;
use App\Entity\Vehicle;
use App\Enum\BookingStatus;

class AdminTest extends DemoDataWebTestCase
{
    public function testAVisitorIsSentToTheLoginPage(): void
    {
        $this->client->request('GET', '/admin');

        self::assertResponseRedirects();
        self::assertStringEndsWith('/login', (string) $this->client->getResponse()->headers->get('Location'));
    }

    public function testAMemberCannotOpenTheBackOffice(): void
    {
        $this->client->loginUser($this->user('amina'));
        $this->client->request('GET', '/admin/trip');

        self::assertResponseStatusCodeSame(403);
    }

    public function testEveryBackOfficeScreenOpens(): void
    {
        $this->client->loginUser($this->user('admin'));

        $screens = [
            'trip' => Trip::class,
            'booking' => Booking::class,
            'review' => Review::class,
            'user' => User::class,
            'vehicle' => Vehicle::class,
            'city' => City::class,
        ];
        $urls = ['/admin/user/%d/edit' => User::class, '/admin/vehicle/%d/edit' => Vehicle::class];
        $pages = ['/admin/vehicle/new', '/admin/city/new'];

        foreach ($screens as $path => $class) {
            $pages[] = '/admin/'.$path;
            $urls['/admin/'.$path.'/%d'] = $class;
        }

        foreach ($urls as $pattern => $class) {
            $pages[] = sprintf($pattern, $this->findOne($class)->getId());
        }

        $pages[] = '/admin/booking/'.$this->findOne(Booking::class, ['status' => BookingStatus::Cancelled])->getId();

        foreach ($pages as $page) {
            $this->client->request('GET', $page);
            self::assertResponseIsSuccessful($page);
        }
    }

    public function testTripsAndBookingsCannotBeChangedByHand(): void
    {
        $this->client->loginUser($this->user('admin'));
        $bookingId = $this->findOne(Booking::class)->getId();

        foreach (['/admin/trip/new', '/admin/booking/'.$bookingId.'/edit'] as $page) {
            $this->client->request('GET', $page);
            self::assertResponseStatusCodeSame(403, $page);
        }
    }

    public function testACityCanBeRenamed(): void
    {
        $this->client->loginUser($this->user('admin'));
        $id = $this->findOne(City::class, ['name' => 'Tiznit'])->getId();

        $crawler = $this->client->request('GET', '/admin/city/'.$id.'/edit');
        $this->client->submit($crawler->filter('form[name="City"]')->form(), ['City[name]' => 'Tafraout']);

        self::assertResponseRedirects();
        $this->entityManager()->clear();
        self::assertSame('Tafraout', $this->findOne(City::class, ['id' => $id])->getName());
    }

    public function testAnEmptyCityNameIsRefused(): void
    {
        $this->client->loginUser($this->user('admin'));
        $id = $this->findOne(City::class, ['name' => 'Tiznit'])->getId();

        $crawler = $this->client->request('GET', '/admin/city/'.$id.'/edit');
        $this->client->submit($crawler->filter('form[name="City"]')->form(), ['City[name]' => '']);

        self::assertResponseStatusCodeSame(422);
        $this->entityManager()->clear();
        self::assertSame('Tiznit', $this->findOne(City::class, ['id' => $id])->getName());
    }
}
