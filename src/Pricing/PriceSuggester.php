<?php

namespace App\Pricing;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Cost sharing: a price per seat and per kilometre of road, rounded to 5 DH. */
final class PriceSuggester
{
    private const STEP = 5.0;

    public function __construct(
        #[Autowire(env: 'float:PRICE_PER_KM_DH')]
        private readonly float $pricePerKm,
    ) {
    }

    /** Suggested price of one seat, in dirhams. Never less than 5 DH. */
    public function forDistance(float $meters): float
    {
        return max(self::STEP, round($meters / 1000 * $this->pricePerKm / self::STEP) * self::STEP);
    }
}
