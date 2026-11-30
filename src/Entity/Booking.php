<?php

namespace App\Entity;

use App\Enum\BookingStatus;
use App\Enum\TripStatus;
use App\Repository\BookingRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Seats reserved by a passenger between two stops of a trip.
 *
 * Seat availability is NOT checked here: it will be reserved atomically in the
 * database, the only reliable way when two passengers book at the same time.
 */
#[ORM\Entity(repositoryClass: BookingRepository::class)]
#[ORM\Index(name: 'idx_booking_status', fields: ['status'])]
class Booking
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Trip $trip;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $passenger;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private TripStop $fromStop;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private TripStop $toStop;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $seats;

    /** Price of one seat, copied at booking time, in centimes. */
    #[ORM\Column]
    private int $unitPriceCents;

    #[ORM\Column(length: 20, enumType: BookingStatus::class)]
    private BookingStatus $status = BookingStatus::Confirmed;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(User $passenger, TripStop $fromStop, TripStop $toStop, int $seats)
    {
        $trip = $fromStop->getTrip();

        if ($toStop->getTrip() !== $trip) {
            throw new \DomainException('Les deux arrêts doivent appartenir au même trajet.');
        }

        if ($fromStop->getPosition() >= $toStop->getPosition()) {
            throw new \DomainException('La descente doit se situer après la montée.');
        }

        if (TripStatus::Published !== $trip->getStatus()) {
            throw new \DomainException('Ce trajet n\'est plus ouvert à la réservation.');
        }

        if ($passenger === $trip->getDriver()) {
            throw new \DomainException('Le conducteur ne peut pas réserver son propre trajet.');
        }

        if ($seats < 1 || $seats > $trip->getSeatsOffered()) {
            throw new \DomainException('Nombre de places invalide.');
        }

        $this->trip = $trip;
        $this->passenger = $passenger;
        $this->fromStop = $fromStop;
        $this->toStop = $toStop;
        $this->seats = $seats;
        $this->unitPriceCents = $trip->priceCentsBetween($fromStop, $toStop);
        $this->createdAt = new \DateTimeImmutable();
    }

    public function __toString(): string
    {
        return sprintf('%s : %s → %s', $this->passenger, $this->fromStop->getCity(), $this->toStop->getCity());
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTrip(): Trip
    {
        return $this->trip;
    }

    public function getPassenger(): User
    {
        return $this->passenger;
    }

    public function getFromStop(): TripStop
    {
        return $this->fromStop;
    }

    public function getToStop(): TripStop
    {
        return $this->toStop;
    }

    public function getSeats(): int
    {
        return $this->seats;
    }

    public function getUnitPriceCents(): int
    {
        return $this->unitPriceCents;
    }

    public function getTotalPriceCents(): int
    {
        return $this->unitPriceCents * $this->seats;
    }

    public function getStatus(): BookingStatus
    {
        return $this->status;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
