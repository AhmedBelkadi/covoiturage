<?php

namespace App\Service;

use App\Entity\Booking;
use App\Entity\Trip;
use App\Entity\User;
use App\Enum\BookingStatus;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Anyone who was in the car may confirm an arrived trip, so a driver who forgets
 * (or avoids a bad mark) cannot keep the reviews closed.
 */
final class TripCompletionService
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function complete(Trip $trip, User $user, \DateTimeImmutable $now = new \DateTimeImmutable()): void
    {
        if ($trip->getDriver() !== $user && !$this->travelled($user, $trip)) {
            throw new \DomainException('Seuls le conducteur et les passagers peuvent confirmer ce trajet.');
        }

        $trip->complete($now);
        $this->entityManager->flush();
    }

    private function travelled(User $user, Trip $trip): bool
    {
        return $this->entityManager->getRepository(Booking::class)->count([
            'trip' => $trip,
            'passenger' => $user,
            'status' => BookingStatus::Confirmed,
        ]) > 0;
    }
}
