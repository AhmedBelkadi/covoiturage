<?php

namespace App\Service;

use App\Geo\RoadRouter;
use App\Pricing\PriceSuggester;
use App\Pricing\SuggestedLeg;
use App\Publishing\TripDraft;

final class TripPriceSuggester
{
    public function __construct(
        private readonly RoadRouter $router,
        private readonly PriceSuggester $prices,
    ) {
    }

    /**
     * Writes a suggested price, from the road distance, on every stop of the draft but the first.
     * Only the cities are needed: times and seats may still be empty.
     *
     * @return list<SuggestedLeg>
     *
     * @throws \DomainException
     */
    public function fill(TripDraft $draft): array
    {
        $stops = $draft->route();
        $cities = [];

        foreach ($stops as $stop) {
            if (null === $stop->city) {
                throw new \DomainException('Choisissez les villes du trajet avant de demander un prix.');
            }

            if (\in_array($stop->city, $cities, true)) {
                throw new \DomainException('Une ville ne peut apparaître qu\'une fois dans le trajet.');
            }

            $cities[] = $stop->city;
        }

        $route = $this->router->route($cities)
            ?? throw new \DomainException('Le calcul de distance est indisponible pour le moment : saisissez les prix vous-même.');
        $legs = [];

        foreach ($route->legs as $index => $leg) {
            $price = $this->prices->forDistance($leg->distanceMeters);
            $stops[$index + 1]->price = $price;
            $legs[] = new SuggestedLeg(
                (string) $cities[$index],
                (string) $cities[$index + 1],
                (int) round($leg->distanceMeters / 1000),
                (int) round($leg->durationSeconds / 60),
                $price,
            );
        }

        return $legs;
    }
}
