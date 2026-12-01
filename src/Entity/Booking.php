<?php

namespace App\Entity;

use App\Enum\BookingStatus;
use App\Enum\CancelledBy;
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
    /** Passenger refund: 100 % up to this many hours before boarding... */
    private const FULL_REFUND_HOURS = 24;

    /** ...then 50 % up to this many hours before, then nothing. */
    private const HALF_REFUND_HOURS = 2;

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

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $cancelledAt = null;

    #[ORM\Column(length: 20, nullable: true, enumType: CancelledBy::class)]
    private ?CancelledBy $cancelledBy = null;

    /** Amount given back to the passenger (simulated payment), in centimes. */
    #[ORM\Column]
    private int $refundCents = 0;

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

    /**
     * Marks the booking as cancelled and computes the refund.
     * Seats are released by CancellationService.
     */
    public function cancel(CancelledBy $by, \DateTimeImmutable $now): void
    {
        if (BookingStatus::Confirmed !== $this->status) {
            throw new \DomainException('Cette réservation est déjà annulée.');
        }

        if ($this->fromStop->getScheduledAt() <= $now) {
            throw new \DomainException('Impossible d\'annuler après l\'heure de départ.');
        }

        $this->refundCents = CancelledBy::Driver === $by
            ? $this->getTotalPriceCents()
            : $this->passengerRefundCents($now);
        $this->status = BookingStatus::Cancelled;
        $this->cancelledBy = $by;
        $this->cancelledAt = $now;
    }

    /** Reviews are open once the trip is done, for bookings that were not cancelled. */
    public function isReviewable(): bool
    {
        return BookingStatus::Confirmed === $this->status && TripStatus::Completed === $this->trip->getStatus();
    }

    /** A booking can be cancelled while it is confirmed and boarding time is still ahead. */
    public function isCancellable(\DateTimeImmutable $now): bool
    {
        return BookingStatus::Confirmed === $this->status && $this->fromStop->getScheduledAt() > $now;
    }

    /** What the passenger gets back by cancelling at that moment, in centimes. */
    public function passengerRefundCents(\DateTimeImmutable $now): int
    {
        return intdiv($this->getTotalPriceCents() * $this->passengerRefundPercent($now), 100);
    }

    private function passengerRefundPercent(\DateTimeImmutable $now): int
    {
        $departure = $this->fromStop->getScheduledAt();

        return match (true) {
            $now <= $departure->modify(sprintf('-%d hours', self::FULL_REFUND_HOURS)) => 100,
            $now <= $departure->modify(sprintf('-%d hours', self::HALF_REFUND_HOURS)) => 50,
            default => 0,
        };
    }

    public function getCancelledAt(): ?\DateTimeImmutable
    {
        return $this->cancelledAt;
    }

    public function getCancelledBy(): ?CancelledBy
    {
        return $this->cancelledBy;
    }

    public function getRefundCents(): int
    {
        return $this->refundCents;
    }

    /** The part of the trip that was booked. */
    public function getSegment(): string
    {
        return sprintf('%s → %s', $this->fromStop->getCity(), $this->toStop->getCity());
    }

    public function __toString(): string
    {
        return sprintf('%s : %s', $this->passenger, $this->getSegment());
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
