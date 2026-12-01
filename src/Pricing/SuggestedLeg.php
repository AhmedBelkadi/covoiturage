<?php

namespace App\Pricing;

/** What the driver is told about one leg when asking for a price. */
final class SuggestedLeg
{
    public function __construct(
        public readonly string $from,
        public readonly string $to,
        public readonly int $distanceKm,
        public readonly int $durationMinutes,
        public readonly float $price,
    ) {
    }
}
