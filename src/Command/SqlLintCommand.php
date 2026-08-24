<?php

declare(strict_types=1);

namespace App\Command;

use App\Oracle\Exception\WriteOperationBlockedException;
use App\Oracle\ReadOnly\SqlGuard;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Controle statique de toutes les requetes du repertoire sql/.
 *
 * Cette commande est un verrou de plus : une requete interdite est detectee en
 * integration continue, avant d'avoir la moindre chance d'etre executee.
 */
#[AsCommand(
    name: 'app:sql:lint',
    description: 'Verifie que toutes les requetes du repertoire sql/ sont des lectures',
)]
final class SqlLintCommand extends Command
{
    public function __construct(
        private readonly SqlGuard $guard,
        #[Autowire('%app.sql_dir%')]
        private readonly string $sqlDir,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Controle des requetes SQL');

        if (!is_dir($this->sqlDir)) {
            $io->error(\sprintf('Repertoire introuvable : %s', $this->sqlDir));

            return Command::FAILURE;
        }

        $files = $this->findSqlFiles();

        if ([] === $files) {
            $io->warning('Aucun fichier .sql trouve.');

            return Command::SUCCESS;
        }

        $failures = [];

        foreach ($files as $path) {
            $relative = substr($path, \strlen($this->sqlDir) + 1);
            $sql = (string) file_get_contents($path);
            $sql = rtrim(rtrim(preg_replace('/^\xEF\xBB\xBF/', '', $sql) ?? $sql), ';');

            try {
                $this->guard->assertIsReadOnly($sql);
            } catch (WriteOperationBlockedException $exception) {
                $failures[$relative] = $exception->getMessage();
            }
        }

        if ([] !== $failures) {
            $io->error(\sprintf('%d requete(s) refusee(s) :', \count($failures)));

            foreach ($failures as $relative => $message) {
                $io->writeln(\sprintf(' <fg=red>%s</>', $relative));
                $io->writeln(\sprintf('   %s', $message));
            }

            return Command::FAILURE;
        }

        $io->success(\sprintf('%d requete(s) verifiee(s) : toutes sont des lectures.', \count($files)));

        return Command::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function findSqlFiles(): array
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->sqlDir, \FilesystemIterator::SKIP_DOTS),
        );

        $files = [];

        /** @var \SplFileInfo $file */
        foreach ($iterator as $file) {
            if ($file->isFile() && 'sql' === strtolower($file->getExtension())) {
                $files[] = $file->getPathname();
            }
        }

        sort($files);

        return $files;
    }
}
