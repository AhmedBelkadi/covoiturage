<?php

namespace App\Controller;

use App\Entity\Trip;
use App\Entity\TripStop;
use App\Entity\User;
use App\Form\TripSearchType;
use App\Geo\TripMapFactory;
use App\Repository\BookingRepository;
use App\Repository\ReviewRepository;
use App\Repository\TripRepository;
use App\Search\TripSearch;
use App\Service\BookingService;
use App\Service\TripCompletionService;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class TripController extends AbstractController
{
    /** A trip seen between two of its stops, given by their position (0 = first). */
    private const SEGMENT = ['id' => '\d+', 'from' => '\d+', 'to' => '\d+'];

    #[Route('/trajets', name: 'app_trip_search', methods: ['GET'])]
    public function search(Request $request, TripRepository $trips, ReviewRepository $reviews): Response
    {
        $search = new TripSearch();
        $form = $this->createForm(TripSearchType::class, $search, ['action' => $this->generateUrl('app_trip_search')]);
        $form->handleRequest($request);

        $results = null;

        if ($form->isSubmitted() && $form->isValid()) {
            $results = $trips->search($search->from, $search->to, $search->date, new \DateTimeImmutable());
        }

        return $this->render('trip/search.html.twig', [
            'form' => $form,
            'search' => $search,
            'trips' => $results,
            'ratings' => $reviews->driverRatings(array_map(static fn (Trip $trip): User => $trip->getDriver(), $results ?? [])),
        ]);
    }

    #[Route('/trajets/{id}/{from}-{to}', name: 'app_trip_show', requirements: self::SEGMENT, methods: ['GET'])]
    public function show(
        #[MapEntity(id: 'id')] Trip $trip,
        int $from,
        int $to,
        BookingRepository $bookings,
        ReviewRepository $reviews,
        TripMapFactory $maps,
    ): Response {
        [$departure, $arrival] = $this->segment($trip, $from, $to);
        $user = $this->getUser();

        return $this->render('trip/show.html.twig', [
            'trip' => $trip,
            'departure' => $departure,
            'arrival' => $arrival,
            'price' => $trip->priceCentsBetween($departure, $arrival),
            'available' => $trip->seatsAvailableBetween($departure, $arrival),
            'open' => $trip->isOpenForBooking($departure, new \DateTimeImmutable()),
            'is_driver' => $user === $trip->getDriver(),
            'existing' => $user instanceof User ? $bookings->findOverlapping($user, $departure, $arrival) : null,
            'form' => $this->bookingForm($trip, $departure, $arrival),
            'rating' => $reviews->driverRatings([$trip->getDriver()])[$trip->getDriver()->getId()] ?? null,
            'trip_map' => $maps->forCities($trip->getCities()),
        ]);
    }

    /** "The trip took place": confirmed by the driver or by a passenger, which opens the reviews. */
    #[Route('/trajets/{id}/effectue', name: 'app_trip_complete', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function complete(
        #[MapEntity(id: 'id')] Trip $trip,
        #[CurrentUser] User $user,
        Request $request,
        TripCompletionService $completion,
    ): Response {
        if (!$this->isCsrfTokenValid('submit', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }

        try {
            $completion->complete($trip, $user);
            $this->addFlash('success', 'Trajet effectué : vous pouvez maintenant laisser un avis.');
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $user === $trip->getDriver()
            ? $this->redirectToRoute('app_driver_trip', ['id' => $trip->getId()])
            : $this->redirectToRoute('app_booking_index');
    }

    /**
     * A visitor who follows the link here is sent to the login page, then brought back.
     */
    #[Route('/trajets/{id}/{from}-{to}/reserver', name: 'app_trip_book', requirements: self::SEGMENT, methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function book(
        #[MapEntity(id: 'id')] Trip $trip,
        int $from,
        int $to,
        Request $request,
        #[CurrentUser] User $user,
        BookingService $bookingService,
    ): Response {
        [$departure, $arrival] = $this->segment($trip, $from, $to);
        $page = ['id' => $trip->getId(), 'from' => $from, 'to' => $to];

        $form = $this->bookingForm($trip, $departure, $arrival);
        $form->handleRequest($request);

        if (!$form->isSubmitted()) {
            return $this->redirectToRoute('app_trip_show', $page);
        }

        if (!$form->isValid()) {
            foreach ($form->getErrors(true) as $error) {
                $this->addFlash('error', $error->getMessage());
            }

            return $this->redirectToRoute('app_trip_show', $page);
        }

        try {
            $bookingService->book($user, $departure, $arrival, $form->get('seats')->getData());
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());

            return $this->redirectToRoute('app_trip_show', $page);
        }

        $this->addFlash('success', 'Réservation confirmée (paiement simulé).');

        return $this->redirectToRoute('app_booking_index');
    }

    /** @return array{TripStop, TripStop} */
    private function segment(Trip $trip, int $from, int $to): array
    {
        $departure = $trip->getStops()->get($from);
        $arrival = $trip->getStops()->get($to);

        if (null === $departure || null === $arrival || $from >= $to) {
            throw $this->createNotFoundException('Cette portion de trajet n\'existe pas.');
        }

        return [$departure, $arrival];
    }

    /** The choices help the passenger; BookingService is what really protects the seats. */
    private function bookingForm(Trip $trip, TripStop $from, TripStop $to): FormInterface
    {
        $available = $trip->seatsAvailableBetween($from, $to);
        $choices = $available > 0 ? range(1, $available) : [];

        return $this->createFormBuilder(['seats' => 1], [
            'action' => $this->generateUrl('app_trip_book', [
                'id' => $trip->getId(),
                'from' => $from->getPosition(),
                'to' => $to->getPosition(),
            ]),
        ])
            ->add('seats', ChoiceType::class, [
                'label' => 'Nombre de places',
                'choices' => array_combine($choices, $choices),
                'invalid_message' => 'Ce nombre de places n\'est plus disponible.',
            ])
            ->getForm();
    }
}
