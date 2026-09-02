<?php

declare(strict_types=1);

namespace App\Indicator\Impayes;

use App\Oracle\Exception\OracleQueryException;
use App\Oracle\Query\OracleQueryRunner;
use App\Oracle\Query\QueryContext;
use App\Oracle\Sql\SqlLoader;
use App\Security\Scope\DataScope;

final readonly class ImpayesOracleRepository
{
    public function __construct(
        private SqlLoader $sqlLoader,
        private OracleQueryRunner $queryRunner,
        private ImpayesScopeParameters $scopeParameters,
        private ImpayesWideRowParser $parser,
    ) {
    }

    public function aggregate(DataScope $scope): ImpayesAggregationState
    {
        $state = new ImpayesAggregationState();

        if ($scope->isEmpty()) {
            return $state;
        }

        try {
            $bind = $this->scopeParameters->bind($scope);

            foreach ($this->queryRunner->iterateAssociative(
                $this->sqlLoader->load('indicators/impayes_detail.sql'),
                $bind['params'],
                $bind['types'],
                QueryContext::forIndicator('impayes_detail', 'impayes : detail comptes', $scope),
            ) as $row) {
                $this->parser->feedRow($row, $state);
            }
        } catch (OracleQueryException) {
            // Etat vide — page sans donnees.
        }

        return $state;
    }
}
