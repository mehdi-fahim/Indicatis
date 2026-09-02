<?php

declare(strict_types=1);

namespace App\Controller\Indicator;

use App\Indicator\Impayes\ImpayesIndicatorProviderInterface;
use App\Security\Scope\ScopeResolver;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/indicateurs')]
#[IsGranted('ROLE_USER')]
final class ImpayesIndicatorController extends AbstractController
{
    #[Route('/impayes', name: 'app_indicator_impayes', methods: ['GET'])]
    public function index(
        ImpayesIndicatorProviderInterface $provider,
        ScopeResolver $scopeResolver,
    ): Response {
        return $this->render('indicator/impayes/index.html.twig', [
            'page_title' => 'Impayes locataires',
            'scope' => $scopeResolver->resolve(),
            'indicator' => $provider->buildPage(),
        ]);
    }
}
