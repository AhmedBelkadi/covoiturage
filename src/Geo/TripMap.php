<?php

namespace App\Geo;

/** Everything the map of a trip needs. */
final class TripMap
{
    /**
     * @param list<array{name: string, lat: float, lng: float}> $stops
     * @param list<array{float, float}>                         $line
     * @param int|null                                          $distanceKm null when the road is unknown: the line is then straight
     */
    public function __construct(
        public readonly string $tileUrl,
        public readonly array $stops,
        public readonly array $line,
        public readonly ?int $distanceKm,
    ) {
    }
}
