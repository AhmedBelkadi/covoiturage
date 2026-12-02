<?php

namespace App\Tests\Twig;

use App\Twig\DateExtension;
use PHPUnit\Framework\TestCase;

final class DateExtensionTest extends TestCase
{
    public function testADateIsWrittenInFrenchWords(): void
    {
        self::assertSame('mercredi 2 décembre 2026', DateExtension::long(new \DateTimeImmutable('2026-12-02 08:00')));
    }

    public function testTheFirstOfTheMonthIsAnOrdinal(): void
    {
        self::assertSame('mardi 1er décembre 2026', DateExtension::long(new \DateTimeImmutable('2026-12-01')));
    }
}
