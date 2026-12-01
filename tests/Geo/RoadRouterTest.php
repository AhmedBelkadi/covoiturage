<?php

namespace App\Tests\Geo;

use App\Entity\City;
use App\Geo\OsmClient;
use App\Geo\RoadRouter;
use App\Geo\Throttle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class RoadRouterTest extends TestCase
{
    private const ANSWER = '{"code":"Ok","routes":[{"legs":[{"distance":249500,"duration":11400}],"geometry":{"coordinates":[[-9.5981,30.4278],[-7.9811,31.6295]]}}]}';

    public function testItIdentifiesItselfAndAsksOnlyOnce(): void
    {
        $requests = [];
        $http = new MockHttpClient(static function (string $method, string $url, array $options) use (&$requests): MockResponse {
            $requests[] = [rawurldecode($url), $options['headers']];

            return new MockResponse(self::ANSWER);
        });
        $router = $this->router($http);

        $route = $router->route($this->cities());
        $router->route($this->cities());

        self::assertSame(249500.0, $route->distanceMeters());
        self::assertSame([30.4278, -9.5981], $route->line[0]);
        self::assertCount(1, $requests, 'The second answer comes from the cache.');
        self::assertStringStartsWith('https://osrm.test/route/v1/driving/-9.598100,30.427800;-7.981100,31.629500', $requests[0][0]);
        self::assertContains('User-Agent: test-agent', $requests[0][1]);
    }

    public function testAFailingServiceGivesNoRouteAndIsNotAskedAgainAtOnce(): void
    {
        $http = new MockHttpClient(static fn (): MockResponse => new MockResponse('', ['http_code' => 503]));
        $router = $this->router($http);

        self::assertNull($router->route($this->cities()));
        self::assertNull($router->route($this->cities()));
        self::assertSame(1, $http->getRequestsCount());
    }

    public function testNothingIsSentWhenSwitchedOff(): void
    {
        $http = new MockHttpClient();

        self::assertNull($this->router($http, enabled: false)->route($this->cities()));
        self::assertSame(0, $http->getRequestsCount());
    }

    private function router(MockHttpClient $http, bool $enabled = true): RoadRouter
    {
        $client = new OsmClient($http, new Throttle(sys_get_temp_dir(), 0.0), 'test-agent');

        return new RoadRouter($client, new ArrayAdapter(), $enabled, 'https://osrm.test');
    }

    /** @return list<City> */
    private function cities(): array
    {
        return [
            (new City())->setName('Agadir')->setLatitude(30.4278)->setLongitude(-9.5981),
            (new City())->setName('Marrakech')->setLatitude(31.6295)->setLongitude(-7.9811),
        ];
    }
}
