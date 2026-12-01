<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/** Prices are stored in centimes: {{ 8550|dh }} displays "85,50 DH". */
final class PriceExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [new TwigFilter('dh', self::format(...))];
    }

    public static function format(int $cents): string
    {
        return number_format($cents / 100, 0 === $cents % 100 ? 0 : 2, ',', ' ').' DH';
    }
}
