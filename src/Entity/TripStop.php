<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A city the car goes through. Created only by Trip::addStop().
 */
#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'uniq_trip_stop_position', fields: ['trip', 'position'])]
#[ORM\UniqueConstraint(name: 'uniq_trip_stop_city', fields: ['trip', 'city'])]
#[ORM\Index(name: 'idx_trip_stop_search', fields: ['city', 'scheduledAt'])]
class TripStop
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'stops')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Trip $trip;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private City $city;

    /** Order in the trip, starting at 0. */
    #[ORM\Column(type: Types::SMALLINT)]
    private int $position;

    #[ORM\Column]
    private \DateTimeImmutable $scheduledAt;

    public function __construct(Trip $trip, City $city, int $position, \DateTimeImmutable $scheduledAt)
    {
        $this->trip = $trip;
        $this->city = $city;
        $this->position = $position;
        $this->scheduledAt = $scheduledAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTrip(): Trip
    {
        return $this->trip;
    }

    public function getCity(): City
    {
        return $this->city;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getScheduledAt(): \DateTimeImmutable
    {
        return $this->scheduledAt;
    }
}
