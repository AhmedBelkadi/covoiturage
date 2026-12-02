<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/**
 * Dates written in words: {{ date|long_date }} displays "mercredi 2 décembre 2026".
 * No ambiguity between day and month, unlike 02/12 next to a date field that
 * follows the browser's language.
 */
final class DateExtension extends AbstractExtension
{
    private const DAYS = ['lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];

    private const MONTHS = [
        'janvier', 'février', 'mars', 'avril', 'mai', 'juin',
        'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre',
    ];

    public function getFilters(): array
    {
        return [new TwigFilter('long_date', self::long(...))];
    }

    public static function long(\DateTimeInterface $date): string
    {
        $day = (int) $date->format('j');

        return sprintf(
            '%s %s %s %s',
            self::DAYS[(int) $date->format('N') - 1],
            1 === $day ? '1er' : $day,
            self::MONTHS[(int) $date->format('n') - 1],
            $date->format('Y'),
        );
    }
}
