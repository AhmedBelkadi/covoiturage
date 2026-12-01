<?php

namespace App\Geo;

/** A town as OpenStreetMap knows it. */
final class Town
{
    public function __construct(
        public readonly string $name,
        public readonly float $latitude,
        public readonly float $longitude,
        public readonly string $description,
    ) {
    }
}
