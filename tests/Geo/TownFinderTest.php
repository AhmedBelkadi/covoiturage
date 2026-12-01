<?php

namespace App\Tests\Geo;

use App\Geo\OsmClient;
use App\Geo\ServiceUnavailable;
use App\Geo\Throttle;
use App\Geo\TownFinder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class TownFinderTest extends TestCase
{
    public function testTheSearchIsLimitedToMoroccanTownsAndCached(): void
    {
        $urls = [];
        $http = new MockHttpClient(static function (string $method, string $url) use (&$urls): MockResponse {
            $urls[] = $url;

            return new MockResponse('[{"name":"Ouarzazate","lat":"30.9189","lon":"-6.8934"}]');
        });
        $finder = $this->finder($http);

        $town = $finder->find('Ouarzazate');
        $finder->find('ouarzazate');

        self::assertSame('Ouarzazate', $town->name);
        self::assertSame(30.9189, $town->latitude);
        self::assertCount(1, $urls);
        self::assertStringContainsString('countrycodes=ma', $urls[0]);
        self::assertStringContainsString('featureType=settlement', $urls[0]);
    }

    public function testAnUnknownNameGivesNothing(): void
    {
        self::assertNull($this->finder(new MockHttpClient(new MockResponse('[]')))->find('Inconnue'));
    }

    public function testAFailingServiceIsReported(): void
    {
        $finder = $this->finder(new MockHttpClient(new MockResponse('', ['http_code' => 429])));

        $this->expectException(ServiceUnavailable::class);

        $finder->find('Ouarzazate');
    }

    private function finder(MockHttpClient $http): TownFinder
    {
        $client = new OsmClient($http, new Throttle(sys_get_temp_dir(), 0.0), 'test-agent');

        return new TownFinder($client, new ArrayAdapter(), true, 'https://nominatim.test');
    }
}
