<?php

declare(strict_types=1);

namespace App\Indicator\Vacancy;

use App\Oracle\Exception\OracleQueryException;
use App\Oracle\Query\OracleQueryRunner;
use App\Oracle\Query\QueryContext;
use App\Oracle\Sql\SqlLoader;
use App\Security\Scope\DataScope;
use Doctrine\DBAL\ArrayParameterType;

/**
 * Execute les requetes Oracle dediees a l'indicateur vacance.
 */
final readonly class VacancyOracleRepository
{
    public function __construct(
        private SqlLoader $sqlLoader,
        private OracleQueryRunner $queryRunner,
        private VacancyScopeParameters $scopeParameters,
        private VacancyWideRowParser $parser,
    ) {
    }

    /**
     * Lots vacants detail (centaines de lignes, pas 20 000) — flux iteratif.
     *
     * @return list<array<string, mixed>>
     */
    public function fetchVacantLotsDetail(DataScope $scope): array
    {
        if ($scope->isEmpty()) {
            return [];
        }

        try {
            $bind = $this->scopeParameters->bind($scope);
            $lots = [];

            foreach ($this->queryRunner->iterateAssociative(
                $this->sqlLoader->load('indicators/vacancy_lots_vacants.sql'),
                $bind['params'],
                $bind['types'],
                QueryContext::forIndicator('vacancy_lots', 'vacance : lots vacants', $scope),
            ) as $row) {
                array_push($lots, ...$this->parser->parseRows([$row]));
            }

            return $lots;
        } catch (OracleQueryException) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchPatrimoineMonthly(DataScope $scope): array
    {
        return $this->fetchAll('indicators/vacancy_patrimoine_monthly.sql', $scope, 'vacancy_patrimoine', 'vacance : patrimoine mensuel');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fetchAgencySynthesis(DataScope $scope): array
    {
        return $this->fetchAll('indicators/vacancy_agency_synthesis.sql', $scope, 'vacancy_agency', 'vacance : synthese agences');
    }

    /**
     * @return array{labels: list<string>, conjoncturelle: list<int>, structurelle: list<int>, demolition: list<int>}
     */
    public function fetchMonthlyCategoryChart(DataScope $scope): array
    {
        $rows = $this->fetchAll('indicators/vacancy_monthly_category.sql', $scope, 'vacancy_monthly', 'vacance : repartition mensuelle');

        return $this->mapMonthlyCategoryChart($rows);
    }

    /**
     * @return array{labels: list<string>, values: list<int>}
     */
    public function fetchTypologyChart(DataScope $scope): array
    {
        $rows = $this->fetchAll('indicators/vacancy_typology.sql', $scope, 'vacancy_typology', 'vacance : typologie parc');

        $labels = [];
        $values = [];

        foreach ($rows as $row) {
            $normalized = $this->normalizeRow($row);
            $label = trim((string) ($normalized['typo'] ?? ''));

            if ('' === $label) {
                continue;
            }

            $labels[] = $label;
            $values[] = (int) ($normalized['total'] ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchAll(string $file, DataScope $scope, string $code, string $label): array
    {
        if ($scope->isEmpty()) {
            return [];
        }

        try {
            $bind = $this->scopeParameters->bind($scope);

            return $this->queryRunner->fetchAllAssociative(
                $this->sqlLoader->load($file),
                $bind['params'],
                $bind['types'],
                QueryContext::forIndicator($code, $label, $scope),
            );
        } catch (OracleQueryException) {
            return [];
        }
    }

    /**
     * @param list<array<string, mixed>> $rows
     *
     * @return array{labels: list<string>, conjoncturelle: list<int>, structurelle: list<int>, demolition: list<int>}
     */
    private function mapMonthlyCategoryChart(array $rows): array
    {
        $labels = [];
        $conjonct = [];
        $struct = [];
        $demol = [];

        foreach ($rows as $row) {
            $normalized = $this->normalizeRow($row);
            $period = trim((string) ($normalized['periode'] ?? ''), " '\"");

            if ('' === $period) {
                continue;
            }

            $labels[] = $this->shortPeriod($period);
            $conjonct[] = (int) ($normalized['conjoncturelle'] ?? 0);
            $struct[] = (int) ($normalized['structurelle'] ?? 0) + (int) ($normalized['demolition'] ?? 0);
            $demol[] = (int) ($normalized['demolition'] ?? 0);
        }

        return [
            'labels' => $labels,
            'conjoncturelle' => $conjonct,
            'structurelle' => $struct,
            'demolition' => $demol,
        ];
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function normalizeRow(array $row): array
    {
        $normalized = [];

        foreach ($row as $key => $value) {
            $normalized[strtolower((string) $key)] = $value;
        }

        return $normalized;
    }

    private function shortPeriod(string $period): string
    {
        static $months = [
            '01' => 'Jan', '02' => 'Fev', '03' => 'Mar', '04' => 'Avr',
            '05' => 'Mai', '06' => 'Juin', '07' => 'Juil', '08' => 'Aou',
            '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Dec',
        ];

        if (preg_match('/(\d{2})-(\d{4})/', $period, $m)) {
            return ($months[$m[1]] ?? $m[1]).' '.substr($m[2], 2);
        }

        return $period;
    }

    /**
     * Parametres pour les tests manuels (app:oracle:test --file=...).
     *
     * @return array{params: array<string, mixed>, types: array<string, mixed>}
     */
    public static function manualTestBind(): array
    {
        return [
            'params' => ['scope_unrestricted' => 1, 'scope_agencies' => ['__ALL__']],
            'types' => ['scope_agencies' => ArrayParameterType::STRING],
        ];
    }
}
