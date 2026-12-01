<?php

namespace App\Geo;

use App\Entity\City;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Map images come from OpenStreetMap: https://operations.osmfoundation.org/policies/tiles/
 */
final class TripMapFactory
{
    public function __construct(
        private readonly RoadRouter $router,
        #[Autowire(env: 'bool:OSM_ENABLED')]
        private readonly bool $enabled,
        #[Autowire(env: 'OSM_TILE_URL')]
        private readonly string $tileUrl,
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * @param list<City> $cities
     *
     * @return TripMap|null null when the services are switched off
     */
    public function forCities(array $cities): ?TripMap
    {
        if (!$this->enabled || \count($cities) < 2) {
            return null;
        }

        $route = $this->router->route($cities);
        $stops = array_map(static fn (City $city): array => [
            'name' => (string) $city->getName(),
            'lat' => (float) $city->getLatitude(),
            'lng' => (float) $city->getLongitude(),
        ], $cities);

        return new TripMap(
            $this->tileUrl,
            $stops,
            // Without the routing service, the stops are still shown, joined by straight lines.
            $route?->line ?? array_map(static fn (array $stop): array => [$stop['lat'], $stop['lng']], $stops),
            null === $route ? null : (int) round($route->distanceMeters() / 1000),
        );
    }
}
