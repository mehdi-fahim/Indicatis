<?php

declare(strict_types=1);

namespace App\Oracle\Sql;

use App\Oracle\ReadOnly\SqlGuard;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Charge les requetes metier depuis le repertoire sql/ du projet.
 *
 * Les requetes vivent dans des fichiers .sql et non dans du PHP : elles sont
 * ainsi reprises caractere pour caractere telles qu'elles ont ete fournies,
 * sans echappement ni concatenation, et leur historique est lisible dans Git.
 */
final class SqlLoader
{
    /** @var array<string, string> */
    private array $cache = [];

    public function __construct(
        #[Autowire('%app.sql_dir%')]
        private readonly string $sqlDir,
        private readonly SqlGuard $guard,
    ) {
    }

    /**
     * @param string $reference chemin relatif a sql/, par exemple
     *                          "indicator/patrimoine/vacance_summary.sql"
     *
     * @throws SqlFileNotFoundException
     */
    public function load(string $reference): string
    {
        if (isset($this->cache[$reference])) {
            return $this->cache[$reference];
        }

        $path = $this->resolvePath($reference);
        $contents = @file_get_contents($path);

        if (false === $contents) {
            throw SqlFileNotFoundException::unreadable($reference, $path);
        }

        $sql = $this->clean($contents);

        // Controle a la source : une requete interdite est signalee au
        // chargement, bien avant de pouvoir atteindre Oracle.
        $this->guard->assertIsReadOnly($sql);

        return $this->cache[$reference] = $sql;
    }

    /**
     * @throws SqlFileNotFoundException
     */
    private function resolvePath(string $reference): string
    {
        $root = realpath($this->sqlDir);

        if (false === $root) {
            throw SqlFileNotFoundException::missingRoot($this->sqlDir);
        }

        $path = realpath($root.\DIRECTORY_SEPARATOR.$reference);

        if (false === $path || !is_file($path)) {
            throw SqlFileNotFoundException::notFound($reference, $this->sqlDir);
        }

        // Empeche qu'une reference du type "../../.env" ne sorte du repertoire sql/.
        if (!str_starts_with($path, $root.\DIRECTORY_SEPARATOR)) {
            throw SqlFileNotFoundException::outsideRoot($reference);
        }

        return $path;
    }

    /**
     * Retire le BOM et le point-virgule final.
     *
     * Le point-virgule est une convention des clients SQL interactifs que
     * l'extension oci8 rejette (ORA-00911). Le supprimer ne touche pas a la
     * logique metier de la requete.
     */
    private function clean(string $contents): string
    {
        $sql = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;

        return rtrim(rtrim($sql), ';');
    }
}
