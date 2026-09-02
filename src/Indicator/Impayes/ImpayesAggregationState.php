<?php

declare(strict_types=1);

namespace App\Indicator\Impayes;

/**
 * Accumulateur memoire constante pour les lignes impaye_ama_2.
 */
final class ImpayesAggregationState
{
    public int $accountsCount = 0;

    /** @var list<array{period: string, montant: float, pla: int}> */
    public array $monthly;

    /** @var array<string, array{label: string, montant: float, pla: int}> */
    public array $byGroupe = [];

    /** @var array<string, array{label: string, monthly: list<array{montant: float, pla: int}>}> */
    public array $groupeMonthly = [];

    /** @var array<string, array{label: string, montant: float, pla: int}> */
    public array $byAgency = [];

    public function __construct()
    {
        $this->monthly = array_fill(0, 12, ['period' => '', 'montant' => 0.0, 'pla' => 0]);
    }

    public function addGroupe(string $label, float $montant, int $pla): void
    {
        if (!isset($this->byGroupe[$label])) {
            $this->byGroupe[$label] = ['label' => $label, 'montant' => 0.0, 'pla' => 0];
        }

        $this->byGroupe[$label]['montant'] += $montant;
        $this->byGroupe[$label]['pla'] += $pla;
    }

    public function addGroupeMonth(string $label, int $slot, float $montant, int $pla): void
    {
        if (!isset($this->groupeMonthly[$label])) {
            $this->groupeMonthly[$label] = [
                'label' => $label,
                'monthly' => array_fill(0, 12, ['montant' => 0.0, 'pla' => 0]),
            ];
        }

        $this->groupeMonthly[$label]['monthly'][$slot]['montant'] += $montant;
        $this->groupeMonthly[$label]['monthly'][$slot]['pla'] += $pla;
    }

    public function addAgency(string $label, float $montant, int $pla): void
    {
        if (!isset($this->byAgency[$label])) {
            $this->byAgency[$label] = ['label' => $label, 'montant' => 0.0, 'pla' => 0];
        }

        $this->byAgency[$label]['montant'] += $montant;
        $this->byAgency[$label]['pla'] += $pla;
    }

    public function isEmpty(): bool
    {
        return 0 === $this->accountsCount;
    }
}
