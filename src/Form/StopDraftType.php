<?php

namespace App\Form;

use App\Entity\City;
use App\Publishing\StopDraft;
use App\Repository\CityRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class StopDraftType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        // Nothing is "required" in HTML: intermediate lines may stay empty.
        $builder
            ->add('city', EntityType::class, [
                'label' => 'Ville',
                'class' => City::class,
                'query_builder' => static fn (CityRepository $cities): QueryBuilder => $cities->createQueryBuilder('city')->orderBy('city.name'),
                'placeholder' => 'Choisir une ville',
                'required' => false,
            ])
            ->add('scheduledAt', DateTimeType::class, [
                'label' => 'Date et heure',
                'widget' => 'single_text',
                'input' => 'datetime_immutable',
                'required' => false,
            ]);

        if ($options['with_price']) {
            $builder->add('price', NumberType::class, [
                'label' => 'Prix d\'une place depuis l\'arrêt précédent (DH)',
                'html5' => true,
                'scale' => 2,
                'attr' => ['min' => 0, 'step' => '0.5'],
                'required' => false,
            ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => StopDraft::class, 'with_price' => true]);
        $resolver->setAllowedTypes('with_price', 'bool');
    }
}
