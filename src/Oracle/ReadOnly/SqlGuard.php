<?php

declare(strict_types=1);

namespace App\Oracle\ReadOnly;

use App\Oracle\Exception\WriteOperationBlockedException;

/**
 * Verrou applicatif interdisant toute ecriture sur la base metier Oracle.
 *
 * Le compte Oracle utilise dispose des droits d'ecriture : ce verrou est donc
 * la seule barriere effective. Il est volontairement restrictif par defaut,
 * c'est-a-dire qu'il refuse tout ce qu'il ne sait pas analyser avec certitude.
 *
 * L'analyse se fait en deux temps :
 *   1. normalisation, qui retire commentaires, chaines et identifiants quotes
 *      afin qu'un mot-cle apparaissant dans un libelle ne declenche rien ;
 *   2. verification du verbe de tete puis recherche des mots-cles interdits.
 */
final class SqlGuard
{
    /**
     * Verbes acceptes en tete de requete. Une requete commencant par autre
     * chose est refusee, meme si elle ne contient aucun mot-cle interdit.
     */
    private const ALLOWED_LEADING_KEYWORDS = ['SELECT', 'WITH'];

    /**
     * Mots-cles interdits partout dans la requete.
     *
     * COMMIT, ROLLBACK et SAVEPOINT couvrent le controle transactionnel.
     * BEGIN, DECLARE, CALL et EXECUTE couvrent l'execution de PL/SQL.
     * LOCK et UPDATE couvrent aussi le verrouillage explicite (FOR UPDATE),
     * indesirable pour un outil de consultation.
     * EXPLAIN est exclu car "EXPLAIN PLAN FOR" ecrit dans PLAN_TABLE.
     */
    private const FORBIDDEN_KEYWORDS = [
        'INSERT', 'UPDATE', 'DELETE', 'MERGE',
        'TRUNCATE', 'DROP', 'CREATE', 'ALTER', 'RENAME',
        'GRANT', 'REVOKE', 'AUDIT', 'NOAUDIT',
        'COMMIT', 'ROLLBACK', 'SAVEPOINT', 'LOCK',
        'BEGIN', 'DECLARE', 'EXECUTE', 'EXEC', 'CALL',
        'FLASHBACK', 'PURGE', 'ANALYZE', 'EXPLAIN',
    ];

    /**
     * Caracteres pouvant composer un identifiant Oracle. Ils servent a delimiter
     * les mots-cles : sans cela, une colonne nommee UPDATE_DATE ou CREATED
     * serait refusee a tort.
     */
    private const IDENTIFIER_CHARS = 'A-Za-z0-9_$#';

    /** Delimiteurs apparies des litteraux Oracle en notation q'X...X'. */
    private const Q_QUOTE_PAIRS = ['(' => ')', '[' => ']', '{' => '}', '<' => '>'];

    /**
     * @throws WriteOperationBlockedException si la requete n'est pas une lecture
     */
    public function assertIsReadOnly(string $sql): void
    {
        $normalized = trim($this->normalize($sql));

        if ('' === $normalized) {
            throw WriteOperationBlockedException::emptyStatement();
        }

        if (str_contains(rtrim($normalized, "; \t\n\r"), ';')) {
            throw WriteOperationBlockedException::multipleStatements($sql);
        }

        $leading = $this->leadingKeyword($normalized);

        if (null === $leading || !\in_array($leading, self::ALLOWED_LEADING_KEYWORDS, true)) {
            throw WriteOperationBlockedException::notAReadStatement($leading ?? '?', $sql);
        }

        foreach (self::FORBIDDEN_KEYWORDS as $keyword) {
            if ($this->containsKeyword($normalized, $keyword)) {
                throw WriteOperationBlockedException::forbiddenKeyword($keyword, $sql);
            }
        }
    }

    public function isReadOnly(string $sql): bool
    {
        try {
            $this->assertIsReadOnly($sql);

            return true;
        } catch (WriteOperationBlockedException) {
            return false;
        }
    }

    /**
     * Seule exception au verrou lecture seule : maintenance de ACCESS_USER_INDICATIS.
     *
     * @throws WriteOperationBlockedException si la requete ne cible pas cette table
     */
    public function assertIsAccessMaintenance(string $sql): void
    {
        $normalized = trim($this->normalize($sql));

        if ('' === $normalized) {
            throw WriteOperationBlockedException::emptyStatement();
        }

        if (str_contains(rtrim($normalized, "; \t\n\r"), ';')) {
            throw WriteOperationBlockedException::multipleStatements($sql);
        }

        $leading = $this->leadingKeyword($normalized);

        if ('UPDATE' !== $leading) {
            throw WriteOperationBlockedException::notAReadStatement($leading ?? '?', $sql);
        }

        if (!$this->containsKeyword($normalized, 'ACCESS_USER_INDICATIS')) {
            throw WriteOperationBlockedException::forbiddenKeyword('ACCESS_USER_INDICATIS', $sql);
        }

        foreach (self::FORBIDDEN_KEYWORDS as $keyword) {
            if ('UPDATE' === $keyword) {
                continue;
            }

            if ($this->containsKeyword($normalized, $keyword)) {
                throw WriteOperationBlockedException::forbiddenKeyword($keyword, $sql);
            }
        }
    }

    public function isAccessMaintenance(string $sql): bool
    {
        try {
            $this->assertIsAccessMaintenance($sql);

            return true;
        } catch (WriteOperationBlockedException) {
            return false;
        }
    }

    /**
     * Remplace commentaires, chaines et identifiants quotes par une espace.
     *
     * Le parcours unique est indispensable : traiter les chaines et les
     * commentaires en deux passes independantes permettrait de masquer un
     * mot-cle interdit en imbriquant une apostrophe dans un commentaire.
     */
    private function normalize(string $sql): string
    {
        $length = \strlen($sql);
        $output = '';
        $i = 0;

        while ($i < $length) {
            $char = $sql[$i];
            $next = $sql[$i + 1] ?? '';

            if ('-' === $char && '-' === $next) {
                $end = strcspn($sql, "\r\n", $i);
                $i += $end;
                $output .= ' ';

                continue;
            }

            if ('/' === $char && '*' === $next) {
                $close = strpos($sql, '*/', $i + 2);

                if (false === $close) {
                    throw WriteOperationBlockedException::unterminatedLiteral($sql);
                }

                $i = $close + 2;
                $output .= ' ';

                continue;
            }

            if ('"' === $char) {
                $close = strpos($sql, '"', $i + 1);

                if (false === $close) {
                    throw WriteOperationBlockedException::unterminatedLiteral($sql);
                }

                $i = $close + 1;
                $output .= ' ';

                continue;
            }

            if (('q' === $char || 'Q' === $char) && "'" === $next && isset($sql[$i + 2])) {
                $i = $this->skipQQuotedLiteral($sql, $i);
                $output .= ' ';

                continue;
            }

            if ("'" === $char) {
                $i = $this->skipQuotedLiteral($sql, $i);
                $output .= ' ';

                continue;
            }

            $output .= $char;
            ++$i;
        }

        return $output;
    }

    /**
     * Passe un litteral 'texte', en tenant compte de l'echappement par '' .
     */
    private function skipQuotedLiteral(string $sql, int $start): int
    {
        $length = \strlen($sql);
        $i = $start + 1;

        while ($i < $length) {
            if ("'" !== $sql[$i]) {
                ++$i;

                continue;
            }

            if ("'" === ($sql[$i + 1] ?? '')) {
                $i += 2;

                continue;
            }

            return $i + 1;
        }

        throw WriteOperationBlockedException::unterminatedLiteral($sql);
    }

    /**
     * Passe un litteral Oracle en notation alternative q'[texte]'.
     */
    private function skipQQuotedLiteral(string $sql, int $start): int
    {
        $opening = $sql[$start + 2];
        $closing = self::Q_QUOTE_PAIRS[$opening] ?? $opening;
        $close = strpos($sql, $closing."'", $start + 3);

        if (false === $close) {
            throw WriteOperationBlockedException::unterminatedLiteral($sql);
        }

        return $close + 2;
    }

    /**
     * Premier mot-cle significatif, en ignorant les parentheses ouvrantes des
     * requetes de la forme "(SELECT ...) UNION (SELECT ...)".
     */
    private function leadingKeyword(string $normalized): ?string
    {
        $candidate = ltrim($normalized, "( \t\n\r");

        if (1 !== preg_match('/^['.self::IDENTIFIER_CHARS.']+/', $candidate, $matches)) {
            return null;
        }

        return strtoupper($matches[0]);
    }

    private function containsKeyword(string $normalized, string $keyword): bool
    {
        $pattern = \sprintf(
            '/(?<![%1$s])%2$s(?![%1$s])/i',
            self::IDENTIFIER_CHARS,
            preg_quote($keyword, '/'),
        );

        return 1 === preg_match($pattern, $normalized);
    }
}
