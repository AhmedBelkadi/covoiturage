<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * The road between two consecutive stops: leg N goes from stop N to stop N + 1.
 * Seats and price are counted here.
 */
#[ORM\Entity]
#[ORM\UniqueConstraint(name: 'uniq_trip_leg_position', fields: ['trip', 'position'])]
class TripLeg
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'legs')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Trip $trip;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $position;

    /** Price of one seat, in centimes of dirham. */
    #[ORM\Column]
    private int $priceCents;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $seatsOffered;

    #[ORM\Column(type: Types::SMALLINT)]
    private int $seatsTaken = 0;

    public function __construct(Trip $trip, int $position, int $priceCents, int $seatsOffered)
    {
        $this->trip = $trip;
        $this->position = $position;
        $this->priceCents = $priceCents;
        $this->seatsOffered = $seatsOffered;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTrip(): Trip
    {
        return $this->trip;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function getPriceCents(): int
    {
        return $this->priceCents;
    }

    public function getSeatsOffered(): int
    {
        return $this->seatsOffered;
    }

    public function getSeatsTaken(): int
    {
        return $this->seatsTaken;
    }

    public function getSeatsAvailable(): int
    {
        return $this->seatsOffered - $this->seatsTaken;
    }
}
