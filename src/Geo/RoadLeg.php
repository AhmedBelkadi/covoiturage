<?php

namespace App\Geo;

/** The road between two consecutive cities. */
final class RoadLeg
{
    public function __construct(
        public readonly float $distanceMeters,
        public readonly float $durationSeconds,
    ) {
    }
}
