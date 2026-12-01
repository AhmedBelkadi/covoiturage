<?php

namespace App\Search;

use App\Entity\City;
use Symfony\Component\Validator\Constraints as Assert;

/** What a passenger types in the search form. */
final class TripSearch
{
    #[Assert\NotNull(message: 'Choisissez une ville de départ.')]
    public ?City $from = null;

    #[Assert\NotNull(message: 'Choisissez une ville d\'arrivée.')]
    #[Assert\NotIdenticalTo(propertyPath: 'from', message: 'Le départ et l\'arrivée doivent être différents.')]
    public ?City $to = null;

    #[Assert\NotNull(message: 'Choisissez une date.')]
    public ?\DateTimeImmutable $date = null;
}
