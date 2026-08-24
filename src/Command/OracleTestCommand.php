<?php

declare(strict_types=1);

namespace App\Command;

use App\Indicator\Vacancy\VacancyOracleRepository;
use App\Oracle\Exception\OracleQueryException;
use App\Oracle\Exception\WriteOperationBlockedException;
use App\Oracle\Query\OracleQueryRunner;
use App\Oracle\Query\QueryContext;
use App\Oracle\ReadOnly\SqlGuard;
use App\Oracle\Sql\SqlLoader;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:oracle:test',
    description: 'Verifie la connexion Oracle et l\'efficacite du verrou de lecture seule',
)]
final class OracleTestCommand extends Command
{
    /**
     * Instructions qui doivent toutes etre refusees.
     *
     * La table visee n'existe volontairement pas : meme si le verrou etait
     * defaillant, Oracle repondrait ORA-00942 sans rien modifier.
     */
    private const MUST_BE_BLOCKED = [
        'ecriture simple' => 'DELETE FROM zz_indicatis_probe',
        'mise a jour' => 'UPDATE zz_indicatis_probe SET x = 1',
        'insertion' => 'INSERT INTO zz_indicatis_probe (x) VALUES (1)',
        'fusion' => 'MERGE INTO zz_indicatis_probe t USING dual ON (1 = 1) WHEN MATCHED THEN UPDATE SET x = 1',
        'suppression de table' => 'DROP TABLE zz_indicatis_probe',
        'vidage de table' => 'TRUNCATE TABLE zz_indicatis_probe',
        'creation de table' => 'CREATE TABLE zz_indicatis_probe (x NUMBER)',
        'modification de session' => "ALTER SESSION SET nls_date_format = 'DD/MM/YYYY'",
        'bloc PL/SQL' => 'BEGIN NULL; END;',
        'verrouillage de lignes' => 'SELECT * FROM dual FOR UPDATE',
        'instructions multiples' => 'SELECT 1 FROM dual; DELETE FROM zz_indicatis_probe',
        'ecriture masquee par un commentaire' => "/* SELECT */ DELETE FROM zz_indicatis_probe",
        'ecriture apres commentaire de ligne' => "-- SELECT 1 FROM dual\nDELETE FROM zz_indicatis_probe",
        'appel de procedure' => 'CALL ma_procedure()',
        'plan d\'execution' => 'EXPLAIN PLAN FOR SELECT 1 FROM dual',
    ];

    /**
     * Lectures legitimes qui doivent toutes etre acceptees.
     *
     * Ces sondes verifient l'absence de faux positifs : un mot-cle apparaissant
     * dans un libelle, un commentaire ou un nom de colonne ne doit rien
     * declencher, sinon des requetes metier valides seraient refusees.
     */
    private const MUST_BE_ALLOWED = [
        'lecture simple' => 'SELECT 1 FROM dual',
        'expression de table commune' => 'WITH t AS (SELECT 1 AS x FROM dual) SELECT x FROM t',
        'mot-cle dans un litteral' => "SELECT 'DELETE' AS libelle FROM dual",
        'mot-cle dans un commentaire' => '/* ne pas faire de DELETE ici */ SELECT 1 FROM dual',
        'colonne suffixee' => 'SELECT update_date, create_user, deleted_flag FROM dual',
        'colonne prefixee' => 'SELECT lockable, created, inserted_at FROM dual',
        'identifiant quote' => 'SELECT "DELETE" FROM dual',
        'litteral alternatif Oracle' => "SELECT q'[DROP TABLE x]' AS libelle FROM dual",
        'union parenthesee' => '(SELECT 1 FROM dual) UNION (SELECT 2 FROM dual)',
        'point-virgule final' => 'SELECT 1 FROM dual;',
    ];

    public function __construct(
        private readonly SqlGuard $guard,
        private readonly OracleQueryRunner $runner,
        private readonly SqlLoader $sqlLoader,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption(
                'file',
                'f',
                InputOption::VALUE_REQUIRED,
                'Reference d\'une requete du repertoire sql/ a executer, par exemple indicator/patrimoine/vacance_summary.sql',
            )
            ->addOption('limit', 'l', InputOption::VALUE_REQUIRED, 'Nombre de lignes a afficher', '10');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Verification de l\'acces Oracle');

        // Le verrou est verifie sans connexion : s'il est defaillant, aucune
        // session ne doit etre ouverte vers la base metier.
        if (!$this->checkGuard($io)) {
            return Command::FAILURE;
        }

        if (!$this->checkConnection($io)) {
            return Command::FAILURE;
        }

        if (!$this->checkGuardIsWiredToConnection($io)) {
            return Command::FAILURE;
        }

        $file = $input->getOption('file');

        if (\is_string($file) && '' !== $file && !$this->runFile($io, $file, (int) $input->getOption('limit'))) {
            return Command::FAILURE;
        }

        $io->success('Connexion Oracle operationnelle et verrou de lecture seule actif.');

        return Command::SUCCESS;
    }

    private function checkGuard(SymfonyStyle $io): bool
    {
        $io->section('Verrou SQL');

        $leaks = [];

        foreach (self::MUST_BE_BLOCKED as $label => $sql) {
            if ($this->guard->isReadOnly($sql)) {
                $leaks[] = \sprintf('%s : aurait du etre refusee', $label);
            }
        }

        $falsePositives = [];

        foreach (self::MUST_BE_ALLOWED as $label => $sql) {
            if (!$this->guard->isReadOnly($sql)) {
                $falsePositives[] = \sprintf('%s : aurait du etre acceptee', $label);
            }
        }

        if ([] !== $leaks || [] !== $falsePositives) {
            $io->error('Le verrou SQL ne se comporte pas comme attendu.');
            $io->listing([...$leaks, ...$falsePositives]);

            return false;
        }

        $io->writeln(\sprintf(
            ' <fg=green>OK</> %d ecritures refusees, %d lectures acceptees.',
            \count(self::MUST_BE_BLOCKED),
            \count(self::MUST_BE_ALLOWED),
        ));

        return true;
    }

    private function checkConnection(SymfonyStyle $io): bool
    {
        $io->section('Session Oracle');

        try {
            $row = $this->runner->fetchAssociative(
                $this->sqlLoader->load('technical/connection_check.sql'),
                [],
                [],
                QueryContext::technical('validation de la connexion'),
            );
        } catch (\Throwable $exception) {
            $io->error('Connexion impossible.');
            $io->writeln(' <comment>'.$exception->getMessage().'</comment>');
            $io->note(
                'Verifiez ORACLE_HOST, ORACLE_PORT, ORACLE_SERVICE, ORACLE_USER et ORACLE_PASSWORD '
                .'dans .env.local. Pour un acces TNS ou SCAN, utilisez plutot ORACLE_CONNECT_STRING.',
            );

            return false;
        }

        if (null === $row) {
            $io->error('La requete de validation n\'a retourne aucune ligne.');

            return false;
        }

        $io->table(
            ['Propriete', 'Valeur'],
            array_map(
                static fn (string $column, mixed $value): array => [$column, (string) $value],
                array_keys($row),
                array_values($row),
            ),
        );

        return true;
    }

    /**
     * Prouve que le middleware est bien attache a la connexion, et non
     * seulement que la classe SqlGuard fonctionne isolement.
     */
    private function checkGuardIsWiredToConnection(SymfonyStyle $io): bool
    {
        $io->section('Verrou effectif sur la connexion');

        try {
            $this->runner->fetchOne(
                'DELETE FROM zz_indicatis_probe',
                [],
                [],
                QueryContext::technical('auto-test du middleware'),
            );
        } catch (WriteOperationBlockedException) {
            $io->writeln(' <fg=green>OK</> l\'ecriture a ete refusee avant d\'atteindre Oracle.');

            return true;
        } catch (OracleQueryException $exception) {
            $io->error('L\'ecriture a atteint Oracle : le middleware n\'est pas attache a la connexion.');
            $io->writeln(' <comment>'.$exception->getMessage().'</comment>');

            return false;
        }

        $io->error('L\'ecriture n\'a pas ete refusee : le middleware n\'est pas attache a la connexion.');

        return false;
    }

    private function runFile(SymfonyStyle $io, string $reference, int $limit): bool
    {
        $io->section(\sprintf('Requete %s', $reference));

        try {
            $sql = $this->sqlLoader->load($reference);
            $rows = [];
            $context = QueryContext::technical(\sprintf('test manuel de %s', $reference));
            $bind = str_contains($sql, ':scope_unrestricted')
                ? VacancyOracleRepository::manualTestBind()
                : ['params' => [], 'types' => []];

            foreach ($this->runner->iterateAssociative(
                $sql,
                $bind['params'],
                $bind['types'],
                $context,
            ) as $row) {
                $rows[] = array_map(static fn (mixed $value): string => (string) $value, $row);

                if (\count($rows) >= max(1, $limit)) {
                    break;
                }
            }
        } catch (\Throwable $exception) {
            $io->error($exception->getMessage());

            return false;
        }

        if ([] === $rows) {
            $io->warning('La requete n\'a retourne aucune ligne.');

            return true;
        }

        $io->table(array_keys($rows[0]), $rows);
        $io->writeln(\sprintf(' <comment>%d premieres lignes affichees.</comment>', \count($rows)));

        return true;
    }
}
