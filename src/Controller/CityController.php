<?php

namespace App\Controller;

use App\Entity\City;
use App\Geo\ServiceUnavailable;
use App\Geo\TownFinder;
use App\Repository\CityRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;

#[IsGranted('ROLE_USER')]
class CityController extends AbstractController
{
    /** A driver whose town is missing adds it: its position comes from OpenStreetMap. */
    #[Route('/conducteur/villes', name: 'app_driver_cities', methods: ['GET', 'POST'])]
    public function add(Request $request, TownFinder $finder, CityRepository $cities, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createFormBuilder()
            ->add('name', TextType::class, [
                'label' => 'Nom de la ville',
                'attr' => ['maxlength' => 60],
                'constraints' => [
                    new Assert\NotBlank(message: 'Saisissez le nom d\'une ville.'),
                    new Assert\Length(max: 60),
                    // Letters only: no street address or personal data is sent to the service.
                    new Assert\Regex(pattern: '/^[\p{L}\p{M} \'’-]+$/u', message: 'Saisissez seulement le nom d\'une ville.'),
                ],
            ])
            ->getForm();
        $form->handleRequest($request);

        if ($finder->isEnabled() && $form->isSubmitted() && $form->isValid()) {
            $name = (string) $form->get('name')->getData();

            // A town already in the list costs no request.
            if (null !== $known = $cities->findOneBy(['name' => $name])) {
                return $this->alreadyListed($known->getName());
            }

            try {
                $town = $finder->find($name);

                if (null === $town) {
                    $form->addError(new FormError('Aucune ville marocaine de ce nom n\'a été trouvée.'));
                } elseif (null !== $known = $cities->findOneBy(['name' => $town->name])) {
                    return $this->alreadyListed($known->getName());
                } else {
                    $entityManager->persist((new City())
                        ->setName($town->name)
                        ->setLatitude($town->latitude)
                        ->setLongitude($town->longitude));
                    $entityManager->flush();
                    $this->addFlash('success', sprintf('Ville ajoutée : %s (%s).', $town->name, $town->description));

                    return $this->redirectToRoute('app_driver_cities');
                }
            } catch (ServiceUnavailable) {
                $form->addError(new FormError('Le service de recherche de villes ne répond pas. Réessayez dans un instant.'));
            } catch (UniqueConstraintViolationException) {
                // Two members added it at the same moment: the database kept one.
                return $this->alreadyListed($name);
            }
        }

        return $this->render('city/new.html.twig', ['form' => $form, 'enabled' => $finder->isEnabled()]);
    }

    private function alreadyListed(?string $name): Response
    {
        $this->addFlash('success', sprintf('La ville %s est déjà dans la liste.', $name));

        return $this->redirectToRoute('app_driver_cities');
    }
}
