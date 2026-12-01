<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

/**
 * Back-office. Access is limited to ROLE_ADMIN in config/packages/security.yaml.
 */
#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return $this->redirectToRoute('admin_trip_index');
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('Covoiturage · Administration');
    }

    public function configureCrud(): Crud
    {
        return Crud::new()
            ->setDateTimeFormat('dd/MM/yyyy HH:mm')
            // After login, the stateless "submit" CSRF token expects our JavaScript, which
            // these pages do not load. Admin forms therefore use a session token.
            ->setFormOptions(['csrf_token_id' => 'admin_form']);
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::section('Activité');
        yield MenuItem::linkTo(TripCrudController::class, 'Trajets', 'fa fa-route');
        yield MenuItem::linkTo(BookingCrudController::class, 'Réservations', 'fa fa-ticket');
        yield MenuItem::linkTo(ReviewCrudController::class, 'Avis', 'fa fa-star');

        yield MenuItem::section('Données');
        yield MenuItem::linkTo(UserCrudController::class, 'Utilisateurs', 'fa fa-users');
        yield MenuItem::linkTo(VehicleCrudController::class, 'Véhicules', 'fa fa-car');
        yield MenuItem::linkTo(CityCrudController::class, 'Villes', 'fa fa-location-dot');

        yield MenuItem::section();
        yield MenuItem::linkToUrl('Retour au site', 'fa fa-arrow-left', '/');
    }
}
