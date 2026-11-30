<?php

namespace App\Entity;

use App\Enum\BookingStatus;
use App\Enum\TripStatus;
use App\Repository\ReviewRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * After a completed trip, the passenger rates the driver and the driver rates the passenger.
 */
#[ORM\Entity(repositoryClass: ReviewRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_review_booking_author', fields: ['booking', 'author'])]
class Review
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Booking $booking;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $author;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $target;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $rating;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $comment;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(Booking $booking, User $author, int $rating, ?string $comment = null)
    {
        $trip = $booking->getTrip();

        if (TripStatus::Completed !== $trip->getStatus()) {
            throw new \DomainException('Un avis se dépose uniquement après un trajet effectué.');
        }

        if (BookingStatus::Confirmed !== $booking->getStatus()) {
            throw new \DomainException('Une réservation annulée ne permet pas de laisser un avis.');
        }

        if ($author === $booking->getPassenger()) {
            $target = $trip->getDriver();
        } elseif ($author === $trip->getDriver()) {
            $target = $booking->getPassenger();
        } else {
            throw new \DomainException('Seuls le conducteur et le passager peuvent laisser un avis.');
        }

        if ($rating < 1 || $rating > 5) {
            throw new \DomainException('La note doit être comprise entre 1 et 5.');
        }

        $this->booking = $booking;
        $this->author = $author;
        $this->target = $target;
        $this->rating = $rating;
        $this->comment = $comment;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBooking(): Booking
    {
        return $this->booking;
    }

    public function getAuthor(): User
    {
        return $this->author;
    }

    public function getTarget(): User
    {
        return $this->target;
    }

    public function getRating(): int
    {
        return $this->rating;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
