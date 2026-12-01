<?php

namespace App\Controller;

use App\Entity\Review;
use App\Entity\User;
use App\Enum\TripStatus;
use App\Rating\RatingSummary;
use App\Repository\ReviewRepository;
use App\Repository\TripRepository;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProfileController extends AbstractController
{
    /** Public page: first name and reviews only, never the e-mail or the phone number. */
    #[Route('/membres/{id}', name: 'app_profile', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(#[MapEntity(id: 'id')] User $member, ReviewRepository $reviews, TripRepository $trips): Response
    {
        $received = $reviews->findReceived($member);
        $wasDriver = static fn (Review $review): bool => $review->getBooking()->getTrip()->getDriver() === $member;

        return $this->render('profile/show.html.twig', [
            'member' => $member,
            'reviews' => $received,
            'asDriver' => RatingSummary::of(array_filter($received, $wasDriver)),
            'asPassenger' => RatingSummary::of(array_filter($received, static fn (Review $review): bool => !$wasDriver($review))),
            'tripsDriven' => $trips->count(['driver' => $member, 'status' => TripStatus::Completed]),
        ]);
    }
}
