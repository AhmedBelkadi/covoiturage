<?php

namespace App\Controller;

use App\Form\TripSearchType;
use App\Search\TripSearch;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        $search = new TripSearch();
        $search->date = new \DateTimeImmutable('tomorrow');

        return $this->render('home/index.html.twig', [
            'form' => $this->createForm(TripSearchType::class, $search, ['action' => $this->generateUrl('app_trip_search')]),
        ]);
    }
}
