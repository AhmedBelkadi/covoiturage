<?php

namespace App\Tests\Pricing;

use App\Pricing\PriceSuggester;
use PHPUnit\Framework\TestCase;

final class PriceSuggesterTest extends TestCase
{
    public function testThePriceFollowsTheRoadDistanceRoundedToFiveDirhams(): void
    {
        $prices = new PriceSuggester(0.35);

        // 173 km × 0.35 = 60.55 DH
        self::assertSame(60.0, $prices->forDistance(173000));
        // 250 km × 0.35 = 87.50 DH
        self::assertSame(90.0, $prices->forDistance(250000));
    }

    public function testAShortRideCostsAtLeastFiveDirhams(): void
    {
        self::assertSame(5.0, (new PriceSuggester(0.35))->forDistance(2000));
    }
}
