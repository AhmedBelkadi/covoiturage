<?php

namespace App\Controller\Admin;

use App\Entity\Booking;
use App\Enum\BookingStatus;
use App\Enum\CancelledBy;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Booking> */
class BookingCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Booking::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Réservation')
            ->setEntityLabelInPlural('Réservations')
            ->setDefaultSort(['id' => 'DESC'])
            ->setSearchFields(['passenger.firstName', 'passenger.lastName']);
    }

    /** Read only: seats and refunds are handled by BookingService and CancellationService. */
    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->disable(Action::NEW, Action::EDIT, Action::DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id', 'N°');
        yield AssociationField::new('passenger', 'Passager');
        yield AssociationField::new('trip', 'Trajet');
        yield TextField::new('segment', 'Parcours réservé');
        yield IntegerField::new('seats', 'Places');
        yield $this->money('totalPriceCents', 'Prix total');
        yield ChoiceField::new('status', 'Statut')
            ->setChoices(['Confirmée' => BookingStatus::Confirmed, 'Annulée' => BookingStatus::Cancelled])
            ->renderAsBadges(['confirmed' => 'success', 'cancelled' => 'danger']);
        yield DateTimeField::new('createdAt', 'Réservée le')->onlyOnDetail();
        yield ChoiceField::new('cancelledBy', 'Annulée par')
            ->setChoices(['Passager' => CancelledBy::Passenger, 'Conducteur' => CancelledBy::Driver])
            ->onlyOnDetail();
        yield DateTimeField::new('cancelledAt', 'Annulée le')->onlyOnDetail();
        yield $this->money('refundCents', 'Remboursement')->onlyOnDetail();
    }

    private function money(string $property, string $label): MoneyField
    {
        return MoneyField::new($property, $label)->setCurrency('MAD')->setStoredAsCents();
    }
}
