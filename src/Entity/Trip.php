<?php

namespace App\Entity;

use App\Enum\TripStatus;
use App\Repository\TripRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TripRepository::class)]
#[ORM\Index(name: 'idx_trip_status', fields: ['status'])]
class Trip
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $driver;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Vehicle $vehicle;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $seatsOffered;

    #[ORM\Column(length: 20, enumType: TripStatus::class)]
    private TripStatus $status = TripStatus::Published;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, TripStop> */
    #[ORM\OneToMany(targetEntity: TripStop::class, mappedBy: 'trip', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $stops;

    /** @var Collection<int, TripLeg> */
    #[ORM\OneToMany(targetEntity: TripLeg::class, mappedBy: 'trip', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $legs;

    public function __construct(User $driver, Vehicle $vehicle, int $seatsOffered)
    {
        if ($vehicle->getOwner() !== $driver) {
            throw new \DomainException('Le véhicule doit appartenir au conducteur.');
        }

        if ($seatsOffered < 1 || $seatsOffered > $vehicle->getSeats()) {
            throw new \DomainException('Le nombre de places doit être compris entre 1 et la capacité du véhicule.');
        }

        $this->driver = $driver;
        $this->vehicle = $vehicle;
        $this->seatsOffered = $seatsOffered;
        $this->createdAt = new \DateTimeImmutable();
        $this->stops = new ArrayCollection();
        $this->legs = new ArrayCollection();
    }

    /**
     * Appends a stop. From the second stop on, this also creates the leg leading to it,
     * so a trip with N stops always has N - 1 legs.
     */
    public function addStop(City $city, \DateTimeImmutable $scheduledAt, ?int $priceFromPreviousCents = null): TripStop
    {
        $previous = $this->stops->last() ?: null;

        if (null === $previous && null !== $priceFromPreviousCents) {
            throw new \DomainException('Le premier arrêt n\'a pas de prix.');
        }

        if (null !== $previous) {
            if (null === $priceFromPreviousCents || $priceFromPreviousCents < 0) {
                throw new \DomainException('Chaque tronçon doit avoir un prix positif ou nul.');
            }

            if ($scheduledAt <= $previous->getScheduledAt()) {
                throw new \DomainException('Chaque arrêt doit être plus tard que le précédent.');
            }

            foreach ($this->stops as $stop) {
                if ($stop->getCity() === $city) {
                    throw new \DomainException('Une ville ne peut apparaître qu\'une fois dans un trajet.');
                }
            }
        }

        $stop = new TripStop($this, $city, $this->stops->count(), $scheduledAt);
        $this->stops->add($stop);

        if (null !== $previous) {
            $this->legs->add(new TripLeg($this, $previous->getPosition(), $priceFromPreviousCents, $this->seatsOffered));
        }

        return $stop;
    }

    /**
     * Price of one seat between two stops: the sum of the legs travelled.
     */
    public function priceCentsBetween(TripStop $from, TripStop $to): int
    {
        $total = 0;

        foreach ($this->legs as $leg) {
            if ($leg->getPosition() >= $from->getPosition() && $leg->getPosition() < $to->getPosition()) {
                $total += $leg->getPriceCents();
            }
        }

        return $total;
    }

    public function findStop(City $city): ?TripStop
    {
        foreach ($this->stops as $stop) {
            if ($stop->getCity() === $city) {
                return $stop;
            }
        }

        return null;
    }

    /** Free seats between two stops: those of the busiest leg travelled. */
    public function seatsAvailableBetween(TripStop $from, TripStop $to): int
    {
        $available = $this->seatsOffered;

        foreach ($this->legs as $leg) {
            if ($leg->getPosition() >= $from->getPosition() && $leg->getPosition() < $to->getPosition()) {
                $available = min($available, $leg->getSeatsAvailable());
            }
        }

        return $available;
    }

    public function isOpenForBooking(TripStop $from, \DateTimeImmutable $now): bool
    {
        return TripStatus::Published === $this->status && $from->getScheduledAt() > $now;
    }

    public function canBeCompleted(\DateTimeImmutable $now): bool
    {
        return TripStatus::Published === $this->status
            && $this->stops->count() >= 2
            && $this->stops->last()->getScheduledAt() <= $now;
    }

    public function isCancellable(\DateTimeImmutable $now): bool
    {
        return TripStatus::Published === $this->status && $this->getDepartureAt() > $now;
    }

    /**
     * A published trip is completed once its last stop is in the past.
     */
    public function complete(\DateTimeImmutable $now): void
    {
        if (TripStatus::Published !== $this->status) {
            throw new \DomainException('Seul un trajet publié peut être terminé.');
        }

        if (!$this->canBeCompleted($now)) {
            throw new \DomainException('Le trajet n\'est pas encore arrivé à destination.');
        }

        $this->status = TripStatus::Completed;
    }

    /**
     * A trip can only be cancelled before it leaves.
     */
    public function cancel(\DateTimeImmutable $now): void
    {
        if (TripStatus::Published !== $this->status) {
            throw new \DomainException('Seul un trajet publié peut être annulé.');
        }

        $first = $this->stops->first();

        if ($first && $first->getScheduledAt() <= $now) {
            throw new \DomainException('Un trajet déjà parti ne peut plus être annulé.');
        }

        $this->status = TripStatus::Cancelled;
    }

    /** @return list<City> the cities of the route, in order */
    public function getCities(): array
    {
        $cities = [];

        foreach ($this->stops as $stop) {
            $cities[] = $stop->getCity();
        }

        return $cities;
    }

    /** Every city of the route, in order. */
    public function getItinerary(): string
    {
        $cities = [];

        foreach ($this->stops as $stop) {
            $cities[] = (string) $stop->getCity();
        }

        return implode(' → ', $cities);
    }

    public function getDepartureAt(): ?\DateTimeImmutable
    {
        $first = $this->stops->first();

        return $first ? $first->getScheduledAt() : null;
    }

    /** @return list<string> one readable line per leg, for the back-office */
    public function getLegSummaries(): array
    {
        $stops = [];

        foreach ($this->stops as $stop) {
            $stops[] = $stop;
        }

        $lines = [];

        foreach ($this->legs as $leg) {
            $from = $stops[$leg->getPosition()];
            $to = $stops[$leg->getPosition() + 1];
            $lines[] = sprintf(
                '%s %s → %s %s : %s MAD, places prises %d/%d',
                $from->getCity(),
                $from->getScheduledAt()->format('H:i'),
                $to->getCity(),
                $to->getScheduledAt()->format('H:i'),
                number_format($leg->getPriceCents() / 100, 2, ',', ' '),
                $leg->getSeatsTaken(),
                $leg->getSeatsOffered(),
            );
        }

        return $lines;
    }

    public function __toString(): string
    {
        $first = $this->stops->first();
        $last = $this->stops->last();

        if (!$first || !$last) {
            return 'Trajet sans arrêt';
        }

        return sprintf('%s → %s (%s)', $first->getCity(), $last->getCity(), $first->getScheduledAt()->format('d/m/Y H:i'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDriver(): User
    {
        return $this->driver;
    }

    public function getVehicle(): Vehicle
    {
        return $this->vehicle;
    }

    public function getSeatsOffered(): int
    {
        return $this->seatsOffered;
    }

    public function getStatus(): TripStatus
    {
        return $this->status;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return Collection<int, TripStop> */
    public function getStops(): Collection
    {
        return $this->stops;
    }

    /** @return Collection<int, TripLeg> */
    public function getLegs(): Collection
    {
        return $this->legs;
    }
}
