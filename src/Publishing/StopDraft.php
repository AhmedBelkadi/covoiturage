<?php

namespace App\Publishing;

use App\Entity\City;
use Symfony\Component\Validator\Constraints as Assert;

/** One line of the publication form. */
final class StopDraft
{
    public ?City $city = null;

    public ?\DateTimeImmutable $scheduledAt = null;

    /** Price of one seat from the previous stop, in dirhams. */
    #[Assert\Range(min: 0, max: 5000, notInRangeMessage: 'Le prix doit être compris entre {{ min }} et {{ max }} DH.')]
    public ?float $price = null;

    public function isEmpty(): bool
    {
        return null === $this->city && null === $this->scheduledAt && null === $this->price;
    }
}
