<?php

namespace App\Controller\Admin;

use App\Entity\Trip;
use App\Enum\TripStatus;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ArrayField;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Trip> */
class TripCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Trip::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Trajet')
            ->setEntityLabelInPlural('Trajets')
            ->setDefaultSort(['id' => 'DESC'])
            ->setSearchFields(['driver.firstName', 'driver.lastName']);
    }

    /** Read only: editing a trip by hand would bypass the seat and cancellation rules. */
    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->disable(Action::NEW, Action::EDIT, Action::DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id', 'N°');
        yield TextField::new('itinerary', 'Itinéraire');
        yield DateTimeField::new('departureAt', 'Départ');
        yield AssociationField::new('driver', 'Conducteur');
        yield AssociationField::new('vehicle', 'Véhicule')->onlyOnDetail();
        yield IntegerField::new('seatsOffered', 'Places proposées');
        yield ChoiceField::new('status', 'Statut')
            ->setChoices([
                'Publié' => TripStatus::Published,
                'Terminé' => TripStatus::Completed,
                'Annulé' => TripStatus::Cancelled,
            ])
            ->renderAsBadges(['published' => 'success', 'completed' => 'secondary', 'cancelled' => 'danger']);
        yield ArrayField::new('legSummaries', 'Tronçons')->onlyOnDetail();
    }
}
