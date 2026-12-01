<?php

namespace App\Tests\Entity;

use App\Entity\City;
use App\Entity\Trip;
use App\Entity\User;
use App\Entity\Vehicle;
use PHPUnit\Framework\TestCase;

final class TripTest extends TestCase
{
    private User $driver;
    private Vehicle $vehicle;

    protected function setUp(): void
    {
        $this->driver = new User();
        $this->vehicle = (new Vehicle())->setOwner($this->driver)->setSeats(4);
    }

    public function testThreeStopsCreateTwoLegs(): void
    {
        $trip = new Trip($this->driver, $this->vehicle, 3);
        $trip->addStop($this->city('Agadir'), $this->at('08:00'));
        $trip->addStop($this->city('Marrakech'), $this->at('11:00'), 8000);
        $trip->addStop($this->city('Casablanca'), $this->at('14:00'), 9000);

        self::assertCount(3, $trip->getStops());
        self::assertCount(2, $trip->getLegs());
        self::assertSame(3, $trip->getLegs()->first()->getSeatsAvailable());
        self::assertSame(1, $trip->getLegs()->last()->getPosition());
        self::assertSame(9000, $trip->getLegs()->last()->getPriceCents());
    }

    public function testAStopIsFoundByItsCity(): void
    {
        $trip = new Trip($this->driver, $this->vehicle, 3);
        $agadir = $this->city('Agadir');
        $stop = $trip->addStop($agadir, $this->at('08:00'));

        self::assertSame($stop, $trip->findStop($agadir));
        self::assertNull($trip->findStop($this->city('Rabat')));
    }

    public function testATripIsCancelledBeforeItLeavesAndCompletedAfterItArrives(): void
    {
        $trip = new Trip($this->driver, $this->vehicle, 3);
        $trip->addStop($this->city('Agadir'), $this->at('08:00'));
        $trip->addStop($this->city('Marrakech'), $this->at('11:00'), 8000);

        self::assertTrue($trip->isCancellable($this->at('07:59')));
        self::assertFalse($trip->isCancellable($this->at('08:00')));
        self::assertFalse($trip->canBeCompleted($this->at('10:59')));
        self::assertTrue($trip->canBeCompleted($this->at('11:00')));
    }

    public function testTheCitiesAreListedInRouteOrder(): void
    {
        $agadir = $this->city('Agadir');
        $marrakech = $this->city('Marrakech');
        $trip = new Trip($this->driver, $this->vehicle, 3);
        $trip->addStop($agadir, $this->at('08:00'));
        $trip->addStop($marrakech, $this->at('11:00'), 8000);

        self::assertSame([$agadir, $marrakech], $trip->getCities());
    }

    public function testDriverCannotUseSomeoneElsesVehicle(): void
    {
        $this->expectException(\DomainException::class);

        new Trip(new User(), $this->vehicle, 2);
    }

    public function testCannotOfferMoreSeatsThanTheVehicleHas(): void
    {
        $this->expectException(\DomainException::class);

        new Trip($this->driver, $this->vehicle, 5);
    }

    public function testStopsMustBeInChronologicalOrder(): void
    {
        $trip = new Trip($this->driver, $this->vehicle, 3);
        $trip->addStop($this->city('Agadir'), $this->at('08:00'));

        $this->expectException(\DomainException::class);

        $trip->addStop($this->city('Marrakech'), $this->at('07:00'), 8000);
    }

    public function testCityCannotAppearTwice(): void
    {
        $agadir = $this->city('Agadir');
        $trip = new Trip($this->driver, $this->vehicle, 3);
        $trip->addStop($agadir, $this->at('08:00'));

        $this->expectException(\DomainException::class);

        $trip->addStop($agadir, $this->at('11:00'), 8000);
    }

    private function city(string $name): City
    {
        return (new City())->setName($name);
    }

    private function at(string $time): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-12-05 '.$time);
    }
}
