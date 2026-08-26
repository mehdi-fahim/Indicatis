<?php

declare(strict_types=1);

namespace App\Controller\Indicator;

use App\Indicator\Export\VacancyCsvExporter;
use App\Indicator\Export\VacancyPdfExporter;
use App\Indicator\Vacancy\VacancyIndicatorProviderInterface;
use App\Security\Scope\ScopeResolver;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/indicateurs')]
#[IsGranted('ROLE_USER')]
final class VacancyIndicatorController extends AbstractController
{
    public function __construct(
        #[Autowire('@monolog.logger.business')]
        private readonly LoggerInterface $businessLogger,
    ) {
    }

    #[Route('/vacance', name: 'app_indicator_vacancy', methods: ['GET'])]
    public function index(
        VacancyIndicatorProviderInterface $provider,
        ScopeResolver $scopeResolver,
    ): Response {
        return $this->render('indicator/vacancy/index.html.twig', [
            'page_title' => 'Vacance du patrimoine',
            'scope' => $scopeResolver->resolve(),
            'indicator' => $provider->buildPage(),
        ]);
    }

    #[Route('/vacance/export/csv', name: 'app_indicator_vacancy_export_csv', methods: ['GET'])]
    public function exportCsv(
        VacancyIndicatorProviderInterface $provider,
        VacancyCsvExporter $exporter,
        ScopeResolver $scopeResolver,
    ): Response {
        $scope = $scopeResolver->resolve();
        $user = $scopeResolver->currentUser();
        $data = $provider->buildExport();

        $this->logExport('csv', $data['meta']['vacant_lots_count'], $scope->describe(), $user->getUserIdentifier());

        $content = $exporter->export($data, $scope->describe(), $user->getDisplayName());
        $filename = \sprintf('vacance_patrimoine_%s.csv', (new \DateTimeImmutable())->format('Ymd_His'));

        return new Response($content, Response::HTTP_OK, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => (new ResponseHeaderBag())->makeDisposition(
                ResponseHeaderBag::DISPOSITION_ATTACHMENT,
                $filename,
            ),
        ]);
    }

    #[Route('/vacance/export/lots.csv', name: 'app_indicator_vacancy_export_lots_csv', methods: ['GET'])]
    public function exportVacantLotsCsv(
        Request $request,
        VacancyIndicatorProviderInterface $provider,
        VacancyCsvExporter $exporter,
        ScopeResolver $scopeResolver,
    ): Response {
        $scope = $scopeResolver->resolve();
        $user = $scopeResolver->currentUser();
        $data = $provider->buildExport();
        $category = (string) $request->query->get('category', 'all');

        if (!\in_array($category, ['all', 'conjoncturelle', 'structurelle', 'demolition'], true)) {
            $category = 'all';
        }

        $filtered = $exporter->exportVacantLots($data, $scope->describe(), $user->getDisplayName(), $category);
        $suffix = 'all' === $category ? 'tous' : $category;
        $filename = \sprintf('lots_vacants_%s_%s.csv', $suffix, (new \DateTimeImmutable())->format('Ymd_His'));

        $this->logExport('csv_lots_'.$category, \count($data['vacant_lots']), $scope->describe(), $user->getUserIdentifier());

        return new Response($filtered, Response::HTTP_OK, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => (new ResponseHeaderBag())->makeDisposition(
                ResponseHeaderBag::DISPOSITION_ATTACHMENT,
                $filename,
            ),
        ]);
    }

    #[Route('/vacance/export/pdf', name: 'app_indicator_vacancy_export_pdf', methods: ['GET'])]
    public function exportPdf(
        VacancyIndicatorProviderInterface $provider,
        VacancyPdfExporter $exporter,
        ScopeResolver $scopeResolver,
    ): Response {
        $scope = $scopeResolver->resolve();
        $user = $scopeResolver->currentUser();
        $data = $provider->buildExport();

        $this->logExport('pdf', $data['meta']['vacant_lots_count'], $scope->describe(), $user->getUserIdentifier());

        $content = $exporter->export($data, $scope->describe(), $user->getDisplayName());
        $filename = \sprintf('vacance_patrimoine_%s.pdf', (new \DateTimeImmutable())->format('Ymd_His'));

        return new Response($content, Response::HTTP_OK, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => (new ResponseHeaderBag())->makeDisposition(
                ResponseHeaderBag::DISPOSITION_ATTACHMENT,
                $filename,
            ),
        ]);
    }

    private function logExport(string $format, int $rows, string $scope, string $username): void
    {
        $this->businessLogger->info('Export indicateur vacance', [
            'format' => $format,
            'rows' => $rows,
            'scope' => $scope,
            'user' => $username,
        ]);
    }
}
