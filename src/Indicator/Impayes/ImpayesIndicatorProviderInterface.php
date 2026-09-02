<?php

declare(strict_types=1);

namespace App\Indicator\Impayes;

interface ImpayesIndicatorProviderInterface
{
    /**
     * @return array<string, mixed>
     */
    public function buildPage(): array;
}
