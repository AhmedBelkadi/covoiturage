<?php

namespace App\Geo;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * The only way out to the OpenStreetMap services: calls are spaced and the
 * application identifies itself, as their usage policies require.
 */
final class OsmClient
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly Throttle $throttle,
        #[Autowire(env: 'OSM_USER_AGENT')]
        private readonly string $userAgent,
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {
    }

    /**
     * @param array<string, string|int> $query
     *
     * @return array<mixed> the decoded JSON answer
     *
     * @throws ServiceUnavailable
     */
    public function get(string $service, string $url, array $query): array
    {
        $this->throttle->wait($service);

        try {
            return $this->httpClient->request('GET', $url, [
                'query' => $query,
                'headers' => ['User-Agent' => $this->userAgent],
                'timeout' => 4,
                'max_duration' => 8,
            ])->toArray();
        } catch (ExceptionInterface $exception) {
            $this->logger->warning('The {service} service did not answer.', ['service' => $service, 'exception' => $exception]);

            throw new ServiceUnavailable(sprintf('The %s service did not answer.', $service), 0, $exception);
        }
    }
}
