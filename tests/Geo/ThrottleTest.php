<?php

namespace App\Tests\Geo;

use App\Geo\Throttle;
use PHPUnit\Framework\TestCase;

final class ThrottleTest extends TestCase
{
    public function testTwoCallsToAServiceAreSpacedEvenFromTwoObjects(): void
    {
        $directory = sys_get_temp_dir().'/throttle-'.bin2hex(random_bytes(6));
        $start = microtime(true);

        (new Throttle($directory, 0.3))->wait('osrm');
        // Another object, as another PHP process would have: it reads the same file.
        (new Throttle($directory, 0.3))->wait('osrm');

        self::assertTrue(microtime(true) - $start >= 0.29);

        unlink($directory.'/throttle-osrm.lock');
        rmdir($directory);
    }
}
