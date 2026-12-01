<?php

namespace App\Tests\Support;

use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Stands for OSRM and Nominatim in the HTTP tests: every leg is 100 km long,
 * and the only town Nominatim knows is Ouarzazate.
 */
final class FakeOpenStreetMap
{
    /** @param array<mixed> $options */
    public function __invoke(string $method, string $url, array $options = []): MockResponse
    {
        $path = rawurldecode((string) parse_url($url, \PHP_URL_PATH));

        if (str_contains($path, '/route/v1/driving/')) {
            $points = array_map(
                static fn (string $point): array => array_map('floatval', explode(',', $point)),
                explode(';', substr($path, strrpos($path, '/') + 1)),
            );

            return $this->json(['code' => 'Ok', 'routes' => [[
                'legs' => array_fill(0, \count($points) - 1, ['distance' => 100000, 'duration' => 5400]),
                'geometry' => ['type' => 'LineString', 'coordinates' => $points],
            ]]]);
        }

        parse_str((string) parse_url($url, \PHP_URL_QUERY), $query);

        if ('Ouarzazate' !== ($query['q'] ?? null)) {
            return $this->json([]);
        }

        return $this->json([[
            'name' => 'Ouarzazate',
            'lat' => '30.9189',
            'lon' => '-6.8934',
            'display_name' => 'Ouarzazate, Drâa-Tafilalet, Maroc',
        ]]);
    }

    /** @param array<mixed> $data */
    private function json(array $data): MockResponse
    {
        return new MockResponse(json_encode($data, \JSON_THROW_ON_ERROR));
    }
}
