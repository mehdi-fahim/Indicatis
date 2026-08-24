<?php

declare(strict_types=1);

namespace App\Indicator\Vacancy;

interface VacancyIndicatorProviderInterface
{
    /**
     * @return array<string, mixed>
     */
    public function buildPage(): array;

    /**
     * @return array<string, mixed>
     */
    public function buildExport(): array;
}
