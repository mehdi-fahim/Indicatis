<?php

declare(strict_types=1);

namespace App\Tests\Indicator\Vacancy;

use App\Indicator\Vacancy\VacancyMotifClassifier;
use PHPUnit\Framework\TestCase;

final class VacancyMotifClassifierTest extends TestCase
{
    private VacancyMotifClassifier $classifier;

    protected function setUp(): void
    {
        $this->classifier = new VacancyMotifClassifier();
    }

    public function testBonALouerIsConjoncturelle(): void
    {
        self::assertSame('conjoncturelle', $this->classifier->classify('BON A LOUER'));
    }

    public function testDemolitionIsDemolitionCategory(): void
    {
        self::assertSame('demolition', $this->classifier->classify('DEMOLITION'));
    }

    public function testMiseEnVenteIsStructural(): void
    {
        self::assertSame('structurelle', $this->classifier->classify('MISE EN VENTE'));
    }
}
