<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\User;
use App\Repository\BookingRepository;
use App\Repository\ReviewRepository;
use App\Service\CancellationService;
use App\Twig\PriceExtension;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class BookingController extends AbstractController
{
    #[Route('/mes-reservations', name: 'app_booking_index', methods: ['GET'])]
    public function index(#[CurrentUser] User $user, BookingRepository $bookings, ReviewRepository $reviews): Response
    {
        $now = new \DateTimeImmutable();
        $upcoming = [];
        $history = [];

        foreach ($bookings->findByPassenger($user) as $booking) {
            if ($booking->isCancellable($now)) {
                // The list is latest first: the next departure must come first here.
                array_unshift($upcoming, $booking);
            } else {
                $history[] = $booking;
            }
        }

        return $this->render('booking/index.html.twig', [
            'upcoming' => $upcoming,
            'history' => $history,
            'now' => $now,
            'reviews' => $reviews->findByAuthorKeyedByBooking($user),
        ]);
    }

    #[Route('/mes-reservations/{id}/annuler', name: 'app_booking_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function cancel(
        #[MapEntity(id: 'id')] Booking $booking,
        #[CurrentUser] User $user,
        Request $request,
        CancellationService $cancellations,
    ): Response {
        // Someone else's booking is reported as missing, so ids reveal nothing.
        if ($booking->getPassenger() !== $user) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid('submit', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }

        try {
            $cancellations->cancelByPassenger($booking, $user);
            $this->addFlash('success', sprintf(
                'Réservation annulée. Remboursement (simulé) : %s.',
                PriceExtension::format($booking->getRefundCents()),
            ));
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_booking_index');
    }
}
