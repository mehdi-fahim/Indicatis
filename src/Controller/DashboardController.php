<?php

declare(strict_types=1);

namespace App\Controller;

use App\Reference\ReferenceCatalogInterface;
use App\Security\Scope\ScopeResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_dashboard', methods: ['GET'])]
    public function index(
        ScopeResolver $scopeResolver,
        ReferenceCatalogInterface $catalog,
    ): Response {
        $scope = $scopeResolver->resolve();

        return $this->render('dashboard/index.html.twig', [
            'page_title' => 'Tableau de bord',
            'user' => $scopeResolver->currentUser(),
            'scope' => $scope,
            'agencies' => $catalog->agenciesWithin($scope),
            'services' => $catalog->servicesWithin($scope),
        ]);
    }
}
