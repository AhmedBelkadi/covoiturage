<?php

namespace App\Form;

use App\Entity\User;
use App\Entity\Vehicle;
use App\Publishing\TripDraft;
use App\Repository\VehicleRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class TripDraftType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $driver = $options['driver'];

        $builder
            ->add('vehicle', EntityType::class, [
                'label' => 'Véhicule',
                'class' => Vehicle::class,
                // Only the driver's own cars: any other id is refused by the form.
                'query_builder' => static fn (VehicleRepository $vehicles): QueryBuilder => $vehicles->createQueryBuilder('vehicle')
                    ->andWhere('vehicle.owner = :owner')
                    ->setParameter('owner', $driver)
                    ->orderBy('vehicle.brand'),
                'placeholder' => 'Choisir un véhicule',
            ])
            ->add('seats', IntegerType::class, ['label' => 'Places proposées', 'attr' => ['min' => 1, 'max' => 8]])
            ->add('departure', StopDraftType::class, ['label' => false, 'with_price' => false])
            ->add('via', CollectionType::class, ['label' => false, 'entry_type' => StopDraftType::class, 'entry_options' => ['label' => false]])
            ->add('arrival', StopDraftType::class, ['label' => false]);

        if ($options['with_suggestion']) {
            // This button asks for prices: the rest of the form may still be incomplete.
            $builder->add('suggest', SubmitType::class, [
                'label' => 'Proposer un prix',
                'validation_groups' => false,
                'attr' => ['class' => 'secondary', 'formnovalidate' => 'formnovalidate'],
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => TripDraft::class, 'with_suggestion' => false]);
        $resolver->setRequired('driver');
        $resolver->setAllowedTypes('driver', User::class);
        $resolver->setAllowedTypes('with_suggestion', 'bool');
    }
}
