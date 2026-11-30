<?php

namespace App\Service;

use App\Entity\Booking;
use App\Entity\Trip;
use App\Entity\User;
use App\Enum\BookingStatus;
use App\Enum\CancelledBy;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Cancellations take the same trip lock as bookings, so seats can never be released twice.
 */
final class CancellationService
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function cancelByPassenger(Booking $booking, User $passenger, \DateTimeImmutable $now = new \DateTimeImmutable()): void
    {
        if ($booking->getPassenger() !== $passenger) {
            throw new \DomainException('Seul le passager peut annuler sa réservation.');
        }

        $trip = $booking->getTrip();

        $this->entityManager->getConnection()->transactional(function (Connection $connection) use ($booking, $trip, $now): void {
            $this->lockTrip($connection, $trip);
            // Read the booking again under the lock: it may have been cancelled meanwhile.
            $this->entityManager->refresh($booking);

            $booking->cancel(CancelledBy::Passenger, $now);
            $this->releaseSeats($connection, $booking);
            $this->entityManager->flush();
        });

        $this->refreshLegs($trip);
    }

    public function cancelByDriver(Trip $trip, User $driver, \DateTimeImmutable $now = new \DateTimeImmutable()): void
    {
        if ($trip->getDriver() !== $driver) {
            throw new \DomainException('Seul le conducteur peut annuler ce trajet.');
        }

        $this->entityManager->getConnection()->transactional(function (Connection $connection) use ($trip, $now): void {
            $this->lockTrip($connection, $trip);
            $this->entityManager->refresh($trip);

            $trip->cancel($now);

            $bookings = $this->entityManager->getRepository(Booking::class)
                ->findBy(['trip' => $trip, 'status' => BookingStatus::Confirmed]);

            foreach ($bookings as $booking) {
                $booking->cancel(CancelledBy::Driver, $now);
                $this->releaseSeats($connection, $booking);
            }

            $this->entityManager->flush();
        });

        $this->refreshLegs($trip);
    }

    private function lockTrip(Connection $connection, Trip $trip): void
    {
        $connection->fetchOne('SELECT id FROM trip WHERE id = ? FOR UPDATE', [$trip->getId()]);
    }

    private function releaseSeats(Connection $connection, Booking $booking): void
    {
        $connection->executeStatement(
            'UPDATE trip_leg
                SET seats_taken = seats_taken - :seats
              WHERE trip_id = :trip
                AND position >= :first
                AND position < :last',
            [
                'seats' => $booking->getSeats(),
                'trip' => $booking->getTrip()->getId(),
                'first' => $booking->getFromStop()->getPosition(),
                'last' => $booking->getToStop()->getPosition(),
            ],
            [
                'seats' => ParameterType::INTEGER,
                'trip' => ParameterType::INTEGER,
                'first' => ParameterType::INTEGER,
                'last' => ParameterType::INTEGER,
            ],
        );
    }

    private function refreshLegs(Trip $trip): void
    {
        foreach ($trip->getLegs() as $leg) {
            $this->entityManager->refresh($leg);
        }
    }
}
