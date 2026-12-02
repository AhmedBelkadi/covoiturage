<?php

namespace App\Controller;

use App\Entity\Trip;
use App\Entity\User;
use App\Form\TripSearchType;
use App\Repository\ReviewRepository;
use App\Repository\TripRepository;
use App\Search\TripSearch;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    private const DEPARTURES_SHOWN = 5;

    #[Route('/', name: 'app_home')]
    public function index(TripRepository $trips, ReviewRepository $reviews): Response
    {
        $search = new TripSearch();
        $search->date = new \DateTimeImmutable('tomorrow');
        $departures = $trips->findUpcoming(new \DateTimeImmutable(), self::DEPARTURES_SHOWN);

        return $this->render('home/index.html.twig', [
            'form' => $this->createForm(TripSearchType::class, $search, ['action' => $this->generateUrl('app_trip_search')]),
            'departures' => $departures,
            'ratings' => $reviews->driverRatings(array_map(static fn (Trip $trip): User => $trip->getDriver(), $departures)),
        ]);
    }
}
