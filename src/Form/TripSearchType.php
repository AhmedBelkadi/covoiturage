<?php

namespace App\Form;

use App\Entity\City;
use App\Repository\CityRepository;
use App\Search\TripSearch;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** A GET form, so a search has its own URL that can be shared or reloaded. */
final class TripSearchType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $city = [
            'class' => City::class,
            'query_builder' => static fn (CityRepository $cities): QueryBuilder => $cities->createQueryBuilder('city')->orderBy('city.name'),
            'placeholder' => 'Choisir une ville',
        ];

        $builder
            ->add('from', EntityType::class, ['label' => 'Départ'] + $city)
            ->add('to', EntityType::class, ['label' => 'Arrivée'] + $city)
            ->add('date', DateType::class, ['label' => 'Date', 'widget' => 'single_text', 'input' => 'datetime_immutable']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TripSearch::class,
            'method' => 'GET',
            // Nothing is changed by a search.
            'csrf_protection' => false,
            'allow_extra_fields' => true,
        ]);
    }

    /** Empty prefix: the URL reads ?from=1&to=2&date=2026-12-05. */
    public function getBlockPrefix(): string
    {
        return '';
    }
}
