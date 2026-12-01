<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\Review;
use App\Entity\User;
use App\Repository\ReviewRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;

class ReviewController extends AbstractController
{
    private const ALREADY_DONE = 'Vous avez déjà donné votre avis sur ce trajet.';

    /** The passenger rates the driver, or the driver rates the passenger, depending on who is connected. */
    #[Route('/reservations/{id}/avis', name: 'app_review_new', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function create(
        #[MapEntity(id: 'id')] Booking $booking,
        #[CurrentUser] User $author,
        Request $request,
        ReviewRepository $reviews,
        EntityManagerInterface $entityManager,
    ): Response {
        $trip = $booking->getTrip();
        $isPassenger = $booking->getPassenger() === $author;

        if (!$isPassenger && $trip->getDriver() !== $author) {
            throw $this->createNotFoundException();
        }

        $back = $isPassenger
            ? $this->generateUrl('app_booking_index')
            : $this->generateUrl('app_driver_trip', ['id' => $trip->getId()]);

        if (!$booking->isReviewable()) {
            $this->addFlash('error', 'Un avis se dépose uniquement après un trajet effectué, sur une réservation non annulée.');

            return $this->redirect($back);
        }

        if (null !== $reviews->findOneBy(['booking' => $booking, 'author' => $author])) {
            $this->addFlash('error', self::ALREADY_DONE);

            return $this->redirect($back);
        }

        $form = $this->createFormBuilder()
            ->add('rating', ChoiceType::class, [
                'label' => 'Note',
                'expanded' => true,
                'choices' => ['5 · Excellent' => 5, '4 · Bien' => 4, '3 · Correct' => 3, '2 · Décevant' => 2, '1 · Mauvais' => 1],
                'constraints' => [new Assert\NotNull(message: 'Choisissez une note.')],
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'Commentaire (facultatif, visible sur le profil)',
                'required' => false,
                'attr' => ['rows' => 4, 'maxlength' => 1000],
                'constraints' => [new Assert\Length(max: 1000)],
            ])
            ->getForm();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $entityManager->persist(new Review(
                    $booking,
                    $author,
                    $form->get('rating')->getData(),
                    $form->get('comment')->getData(),
                ));
                $entityManager->flush();
                $this->addFlash('success', 'Merci, votre avis est publié.');
            } catch (UniqueConstraintViolationException) {
                // Two submissions at the same moment: the database kept one.
                $this->addFlash('error', self::ALREADY_DONE);
            }

            return $this->redirect($back);
        }

        return $this->render('review/new.html.twig', [
            'form' => $form,
            'booking' => $booking,
            'target' => $isPassenger ? $trip->getDriver() : $booking->getPassenger(),
            'back' => $back,
        ]);
    }
}
