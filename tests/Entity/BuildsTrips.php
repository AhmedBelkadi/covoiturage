<?php

namespace App\Tests\Entity;

use App\Entity\City;
use App\Entity\Trip;
use App\Entity\User;
use App\Entity\Vehicle;

trait BuildsTrips
{
    /** Agadir → Marrakech (80 DH) → Casablanca (90 DH), 3 seats. */
    private function buildTrip(User $driver): Trip
    {
        $vehicle = (new Vehicle())->setOwner($driver)->setSeats(4);
        $trip = new Trip($driver, $vehicle, 3);
        $trip->addStop((new City())->setName('Agadir'), new \DateTimeImmutable('2026-12-05 08:00'));
        $trip->addStop((new City())->setName('Marrakech'), new \DateTimeImmutable('2026-12-05 11:00'), 8000);
        $trip->addStop((new City())->setName('Casablanca'), new \DateTimeImmutable('2026-12-05 14:00'), 9000);

        return $trip;
    }
}
