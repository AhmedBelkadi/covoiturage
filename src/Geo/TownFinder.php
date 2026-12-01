<?php

namespace App\Geo;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Position of a Moroccan town, asked to Nominatim only when a member submits its name:
 * no autocomplete, no bulk requests, answers cached.
 * Usage policy: https://operations.osmfoundation.org/policies/nominatim/
 */
final class TownFinder
{
    public function __construct(
        private readonly OsmClient $client,
        #[Autowire(service: 'cache.osm')]
        private readonly CacheInterface $cache,
        #[Autowire(env: 'bool:OSM_ENABLED')]
        private readonly bool $enabled,
        #[Autowire(env: 'NOMINATIM_URL')]
        private readonly string $url,
    ) {
    }

    public function isEnabled(): bool
    {
        return $this->enabled;
    }

    /**
     * @return Town|null null when no town has this name
     *
     * @throws ServiceUnavailable
     */
    public function find(string $name): ?Town
    {
        if (!$this->enabled) {
            throw new ServiceUnavailable('The OpenStreetMap services are switched off.');
        }

        // A failure throws inside the callback, so it is not cached.
        return $this->cache->get('town_'.hash('xxh128', $this->url.'|'.mb_strtolower($name)), function () use ($name): ?Town {
            $results = $this->client->get('nominatim', rtrim($this->url, '/').'/search', [
                'q' => $name,
                'countrycodes' => 'ma',
                'featureType' => 'settlement',
                'accept-language' => 'fr,en',
                'format' => 'jsonv2',
                'limit' => 1,
            ]);
            $result = $results[0] ?? null;

            if (!isset($result['name'], $result['lat'], $result['lon']) || '' === $result['name']) {
                return null;
            }

            return new Town(
                mb_substr((string) $result['name'], 0, 100),
                (float) $result['lat'],
                (float) $result['lon'],
                (string) ($result['display_name'] ?? $result['name']),
            );
        });
    }
}
