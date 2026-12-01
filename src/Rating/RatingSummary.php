<?php

namespace App\Rating;

use App\Entity\Review;

/** The average mark of a list of reviews, and how many there are. */
final class RatingSummary
{
    public function __construct(
        public readonly int $count,
        public readonly ?float $average,
    ) {
    }

    /** @param iterable<Review> $reviews */
    public static function of(iterable $reviews): self
    {
        $count = 0;
        $total = 0;

        foreach ($reviews as $review) {
            ++$count;
            $total += $review->getRating();
        }

        return new self($count, $count > 0 ? $total / $count : null);
    }
}
