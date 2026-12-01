<?php

namespace App\Geo;

final class RoadRoute
{
    /**
     * @param list<RoadLeg>             $legs one per pair of consecutive cities
     * @param list<array{float, float}> $line points to draw, latitude first
     */
    public function __construct(
        public readonly array $legs,
        public readonly array $line,
    ) {
    }

    public function distanceMeters(): float
    {
        return array_sum(array_map(static fn (RoadLeg $leg): float => $leg->distanceMeters, $this->legs));
    }

    /**
     * @param array<mixed> $answer of the OSRM "route" service, with a GeoJSON geometry
     *
     * @throws ServiceUnavailable
     */
    public static function fromOsrm(array $answer, int $expectedLegs): self
    {
        $route = $answer['routes'][0] ?? null;
        $legs = [];
        $line = [];

        foreach ($route['legs'] ?? [] as $leg) {
            if (isset($leg['distance'], $leg['duration'])) {
                $legs[] = new RoadLeg((float) $leg['distance'], (float) $leg['duration']);
            }
        }

        // GeoJSON gives longitude first, the map wants latitude first.
        foreach ($route['geometry']['coordinates'] ?? [] as [$longitude, $latitude]) {
            $line[] = [(float) $latitude, (float) $longitude];
        }

        if ('Ok' !== ($answer['code'] ?? null) || \count($legs) !== $expectedLegs || \count($line) < 2) {
            throw new ServiceUnavailable('Unexpected answer from the routing service.');
        }

        return new self($legs, $line);
    }
}
