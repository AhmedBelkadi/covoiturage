<?php

namespace App\Controller;

use App\Entity\City;
use App\Entity\Trip;
use App\Entity\User;
use App\Entity\Vehicle;
use App\Enum\BookingStatus;
use App\Enum\TripStatus;
use App\Form\TripDraftType;
use App\Form\VehicleType;
use App\Geo\TripMapFactory;
use App\Publishing\StopDraft;
use App\Publishing\TripDraft;
use App\Repository\BookingRepository;
use App\Repository\ReviewRepository;
use App\Repository\TripRepository;
use App\Repository\VehicleRepository;
use App\Service\CancellationService;
use App\Service\TripPriceSuggester;
use App\Service\TripPublisher;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Everything a member does as a driver. A trip is only visible here to its own driver. */
#[IsGranted('ROLE_USER')]
#[Route('/conducteur')]
class DriverController extends AbstractController
{
    #[Route('', name: 'app_driver_trips', methods: ['GET'])]
    public function trips(#[CurrentUser] User $driver, TripRepository $trips, BookingRepository $bookings): Response
    {
        $now = new \DateTimeImmutable();
        $sections = ['upcoming' => [], 'current' => [], 'history' => []];
        $bookingCounts = [];

        foreach ($trips->findByDriver($driver) as $trip) {
            $bookingCounts[$trip->getId()] = $bookings->count(['trip' => $trip, 'status' => BookingStatus::Confirmed]);

            if (TripStatus::Published !== $trip->getStatus()) {
                $sections['history'][] = $trip;
            } elseif ($trip->getDepartureAt() > $now) {
                // The list is latest first: the next departure must come first here.
                array_unshift($sections['upcoming'], $trip);
            } else {
                $sections['current'][] = $trip;
            }
        }

        return $this->render('driver/trips.html.twig', $sections + ['bookingCounts' => $bookingCounts]);
    }

    #[Route('/trajets/{id}', name: 'app_driver_trip', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function trip(
        #[MapEntity(id: 'id')] Trip $trip,
        #[CurrentUser] User $driver,
        BookingRepository $bookings,
        ReviewRepository $reviews,
        TripMapFactory $maps,
    ): Response {
        $this->mustBeDriver($trip, $driver);
        $now = new \DateTimeImmutable();

        return $this->render('driver/trip.html.twig', [
            'trip' => $trip,
            'bookings' => $bookings->findByTrip($trip),
            'reviews' => $reviews->findByAuthorKeyedByBooking($driver),
            'cancellable' => $trip->isCancellable($now),
            'completable' => $trip->canBeCompleted($now),
            'trip_map' => $maps->forCities($trip->getCities()),
        ]);
    }

    #[Route('/trajets/{id}/annuler', name: 'app_driver_trip_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function cancel(
        #[MapEntity(id: 'id')] Trip $trip,
        #[CurrentUser] User $driver,
        Request $request,
        CancellationService $cancellations,
    ): Response {
        $this->mustBeDriver($trip, $driver);

        if (!$this->isCsrfTokenValid('submit', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }

        try {
            $cancellations->cancelByDriver($trip, $driver);
            $this->addFlash('success', 'Trajet annulé. Les passagers sont remboursés en totalité (paiement simulé).');
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_driver_trip', ['id' => $trip->getId()]);
    }

    #[Route('/vehicules', name: 'app_driver_vehicles', methods: ['GET', 'POST'])]
    public function vehicles(
        #[CurrentUser] User $driver,
        Request $request,
        VehicleRepository $vehicles,
        EntityManagerInterface $entityManager,
    ): Response {
        $vehicle = (new Vehicle())->setOwner($driver);
        $form = $this->createForm(VehicleType::class, $vehicle);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($vehicle);
            $entityManager->flush();
            $this->addFlash('success', 'Véhicule ajouté.');

            return $this->redirectToRoute('app_driver_vehicles');
        }

        return $this->render('driver/vehicles.html.twig', [
            'vehicles' => $vehicles->findBy(['owner' => $driver], ['brand' => 'ASC']),
            'form' => $form,
        ]);
    }

    #[Route('/publier', name: 'app_driver_publish', methods: ['GET', 'POST'])]
    public function publish(
        #[CurrentUser] User $driver,
        Request $request,
        VehicleRepository $vehicles,
        TripPublisher $publisher,
        TripPriceSuggester $suggester,
        TripMapFactory $maps,
    ): Response {
        if (0 === $vehicles->count(['owner' => $driver])) {
            $this->addFlash('error', 'Ajoutez d\'abord un véhicule pour publier un trajet.');

            return $this->redirectToRoute('app_driver_vehicles');
        }

        $draft = new TripDraft();
        $options = ['driver' => $driver, 'with_suggestion' => $maps->isEnabled()];
        $form = $this->createForm(TripDraftType::class, $draft, $options);
        $form->handleRequest($request);
        $suggestion = [];
        $map = null;

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                if ($form->has('suggest') && $form->get('suggest')->isClicked()) {
                    $suggestion = $suggester->fill($draft);
                    $map = $maps->forCities(array_map(static fn (StopDraft $stop): City => $stop->city, $draft->route()));
                    // A new form, so that the fields show the prices just written in the draft.
                    $form = $this->createForm(TripDraftType::class, $draft, $options);
                } else {
                    $trip = $publisher->publish($driver, $draft);
                    $this->addFlash('success', 'Votre trajet est publié.');

                    return $this->redirectToRoute('app_driver_trip', ['id' => $trip->getId()]);
                }
            } catch (\DomainException $exception) {
                $form->addError(new FormError($exception->getMessage()));
            }
        }

        return $this->render('driver/publish.html.twig', [
            'form' => $form,
            'suggestion' => $suggestion,
            'trip_map' => $map,
        ]);
    }

    /** Someone else's trip is reported as missing. */
    private function mustBeDriver(Trip $trip, User $user): void
    {
        if ($trip->getDriver() !== $user) {
            throw $this->createNotFoundException();
        }
    }
}
