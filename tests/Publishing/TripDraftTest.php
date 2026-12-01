<?php

namespace App\Tests\Publishing;

use App\Entity\City;
use App\Publishing\TripDraft;
use PHPUnit\Framework\TestCase;

final class TripDraftTest extends TestCase
{
    public function testEmptyIntermediateLinesAreIgnored(): void
    {
        $draft = new TripDraft();
        $draft->via[1]->city = (new City())->setName('Safi');

        self::assertSame([$draft->departure, $draft->via[1], $draft->arrival], $draft->route());
    }
}
