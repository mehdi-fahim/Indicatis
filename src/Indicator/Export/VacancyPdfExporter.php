<?php

declare(strict_types=1);

namespace App\Indicator\Export;

use Mpdf\Mpdf;
use Twig\Environment;

final class VacancyPdfExporter
{
    public function __construct(
        private readonly Environment $twig,
        private readonly VacancyPdfChartRenderer $chartRenderer,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public function export(array $data, string $scopeDescription, string $userName): string
    {
        $html = $this->twig->render('indicator/vacancy/export_pdf.html.twig', [
            'data' => $data,
            'scope' => $scopeDescription,
            'user' => $userName,
            'charts' => $this->chartRenderer->renderAll($data),
        ]);

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4-L',
            'margin_left' => 12,
            'margin_right' => 12,
            'margin_top' => 14,
            'margin_bottom' => 14,
            'tempDir' => sys_get_temp_dir(),
        ]);

        $mpdf->SetTitle('Indicatis — Vacance du patrimoine');
        $mpdf->SetAuthor('Indicatis');
        $mpdf->WriteHTML($html);

        return $mpdf->Output('', 'S');
    }
}
