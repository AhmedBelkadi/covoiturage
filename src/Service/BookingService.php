<?php

namespace App\Service;

use App\Entity\Booking;
use App\Entity\TripStop;
use App\Entity\User;
use App\Enum\TripStatus;
use App\Exception\NotEnoughSeatsException;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Doctrine\ORM\EntityManagerInterface;

/**
 * The only way to book: seats are taken and the booking is saved
 * in a single database transaction.
 */
final class BookingService
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function book(
        User $passenger,
        TripStop $from,
        TripStop $to,
        int $seats,
        \DateTimeImmutable $now = new \DateTimeImmutable(),
    ): Booking {
        // The constructor checks direction, driver, trip status and quantity.
        $booking = new Booking($passenger, $from, $to, $seats);

        if ($from->getScheduledAt() <= $now) {
            throw new \DomainException('L\'heure de départ est déjà passée.');
        }

        $trip = $booking->getTrip();

        $this->entityManager->getConnection()->transactional(
            function (Connection $connection) use ($booking, $trip, $passenger, $from, $to, $seats): void {
                // 1. Lock the trip: other bookings of this trip wait here until we are done.
                $status = $connection->fetchOne('SELECT status FROM trip WHERE id = ? FOR UPDATE', [$trip->getId()]);

                if (TripStatus::Published->value !== $status) {
                    throw new \DomainException('Ce trajet n\'est plus ouvert à la réservation.');
                }

                // 2. One booking per passenger on any leg: protects against a double click.
                // Read after the lock, so a booking saved just before is visible.
                $repository = $this->entityManager->getRepository(Booking::class);

                if (null !== $repository->findOverlapping($passenger, $from, $to)) {
                    throw new \DomainException('Vous avez déjà une réservation sur cette partie du trajet.');
                }

                // 3. Take the seats on each leg travelled, only where enough are left.
                $updatedLegs = $connection->executeStatement(
                    'UPDATE trip_leg
                        SET seats_taken = seats_taken + :added
                      WHERE trip_id = :trip
                        AND position >= :first
                        AND position < :last
                        AND seats_taken + :wanted <= seats_offered',
                    [
                        'added' => $seats,
                        'wanted' => $seats,
                        'trip' => $trip->getId(),
                        'first' => $from->getPosition(),
                        'last' => $to->getPosition(),
                    ],
                    [
                        'added' => ParameterType::INTEGER,
                        'wanted' => ParameterType::INTEGER,
                        'trip' => ParameterType::INTEGER,
                        'first' => ParameterType::INTEGER,
                        'last' => ParameterType::INTEGER,
                    ],
                );

                // 4. All or nothing: one full leg rolls back the whole transaction.
                if ((int) $updatedLegs !== $to->getPosition() - $from->getPosition()) {
                    throw new NotEnoughSeatsException();
                }

                $this->entityManager->persist($booking);
                $this->entityManager->flush();
            }
        );

        // The SQL above bypassed Doctrine: reload the counters held in memory.
        foreach ($trip->getLegs() as $leg) {
            $this->entityManager->refresh($leg);
        }

        return $booking;
    }
}
