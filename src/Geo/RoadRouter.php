<?php

namespace App\Geo;

use App\Entity\City;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Road distances, asked to an OSRM server (https://project-osrm.org).
 * Usage policy of the public server: https://fossgis.de/arbeitsgruppen/osm-server/nutzungsbedingungen
 */
final class RoadRouter
{
    /** A failed request is not repeated before this delay, in seconds. */
    private const RETRY_AFTER = 60;

    public function __construct(
        private readonly OsmClient $client,
        #[Autowire(service: 'cache.osm')]
        private readonly CacheInterface $cache,
        #[Autowire(env: 'bool:OSM_ENABLED')]
        private readonly bool $enabled,
        #[Autowire(env: 'OSRM_URL')]
        private readonly string $url,
    ) {
    }

    /**
     * The road going through these cities in this order, asked in a single request.
     * Null when the service is switched off or does not answer.
     *
     * @param list<City> $cities
     */
    public function route(array $cities): ?RoadRoute
    {
        if (!$this->enabled || \count($cities) < 2) {
            return null;
        }

        // OSRM wants longitude first.
        $points = implode(';', array_map(
            static fn (City $city): string => sprintf('%.6F,%.6F', $city->getLongitude(), $city->getLatitude()),
            $cities,
        ));
        $legs = \count($cities) - 1;

        return $this->cache->get('route_'.hash('xxh128', $this->url.'|'.$points), function (ItemInterface $item) use ($points, $legs): ?RoadRoute {
            try {
                $answer = $this->client->get('osrm', rtrim($this->url, '/').'/route/v1/driving/'.$points, [
                    'overview' => 'simplified',
                    'geometries' => 'geojson',
                ]);

                return RoadRoute::fromOsrm($answer, $legs);
            } catch (ServiceUnavailable) {
                $item->expiresAfter(self::RETRY_AFTER);

                return null;
            }
        });
    }
}
