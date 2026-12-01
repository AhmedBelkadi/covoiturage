<?php

namespace App\Service;

use App\Entity\Trip;
use App\Entity\User;
use App\Publishing\TripDraft;
use Doctrine\ORM\EntityManagerInterface;

final class TripPublisher
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /** Expects a draft that passed validation. */
    public function publish(User $driver, TripDraft $draft, \DateTimeImmutable $now = new \DateTimeImmutable()): Trip
    {
        $trip = new Trip($driver, $draft->vehicle, $draft->seats);

        foreach ($draft->route() as $index => $stop) {
            // Dirhams typed by the driver, centimes stored. The departure has no price.
            $priceCents = 0 === $index ? null : (int) round($stop->price * 100);

            $trip->addStop($stop->city, $stop->scheduledAt, $priceCents);
        }

        if ($trip->getDepartureAt() <= $now) {
            throw new \DomainException('Le départ doit être dans le futur.');
        }

        $this->entityManager->persist($trip);
        $this->entityManager->flush();

        return $trip;
    }
}
