<?php

namespace App\Geo;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Keeps a minimum delay between two calls to the same public service, for the whole
 * application: the lock file is shared by every PHP process of the server.
 * It lives in the cache directory, which is separate for each environment.
 */
final class Throttle
{
    public function __construct(
        #[Autowire('%kernel.cache_dir%')]
        private readonly string $directory,
        #[Autowire(param: 'app.osm.min_interval')]
        private readonly float $minInterval,
    ) {
    }

    /** Returns when the next call to this service is allowed. */
    public function wait(string $service): void
    {
        if (!is_dir($this->directory)) {
            mkdir($this->directory, 0o775, true);
        }

        $file = fopen(sprintf('%s/throttle-%s.lock', $this->directory, $service), 'c+');

        if (false === $file) {
            throw new ServiceUnavailable('The rate limit file cannot be opened.');
        }

        try {
            // Other processes wait here until this one has taken its turn.
            flock($file, \LOCK_EX);

            $delay = (float) stream_get_contents($file) + $this->minInterval - microtime(true);

            if ($delay > 0) {
                usleep((int) ceil(min($delay, $this->minInterval) * 1_000_000));
            }

            ftruncate($file, 0);
            rewind($file);
            fwrite($file, sprintf('%.6F', microtime(true)));
            fflush($file);
        } finally {
            flock($file, \LOCK_UN);
            fclose($file);
        }
    }
}
