<?php

declare(strict_types=1);

namespace App\Tests\Oracle\ReadOnly;

use App\Oracle\Exception\WriteOperationBlockedException;
use App\Oracle\ReadOnly\SqlGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Le compte Oracle possede les droits d'ecriture : ce verrou est la seule
 * barriere effective. Ces tests sont donc a traiter comme des tests de
 * securite, pas comme de la simple couverture.
 */
final class SqlGuardTest extends TestCase
{
    private SqlGuard $guard;

    protected function setUp(): void
    {
        $this->guard = new SqlGuard();
    }

    #[DataProvider('provideForbiddenStatements')]
    public function testWriteStatementsAreRejected(string $sql): void
    {
        $this->expectException(WriteOperationBlockedException::class);

        $this->guard->assertIsReadOnly($sql);
    }

    #[DataProvider('provideAllowedStatements')]
    public function testLegitimateReadsAreAccepted(string $sql): void
    {
        $this->guard->assertIsReadOnly($sql);

        $this->addToAssertionCount(1);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideForbiddenStatements(): iterable
    {
        yield 'insert' => ['INSERT INTO t (x) VALUES (1)'];
        yield 'update' => ['UPDATE t SET x = 1'];
        yield 'delete' => ['DELETE FROM t'];
        yield 'merge' => ['MERGE INTO t USING s ON (1 = 1) WHEN MATCHED THEN UPDATE SET x = 1'];
        yield 'truncate' => ['TRUNCATE TABLE t'];
        yield 'drop' => ['DROP TABLE t'];
        yield 'create' => ['CREATE TABLE t (x NUMBER)'];
        yield 'alter' => ['ALTER TABLE t ADD (y NUMBER)'];
        yield 'alter session' => ["ALTER SESSION SET nls_date_format = 'DD/MM/YYYY'"];
        yield 'grant' => ['GRANT SELECT ON t TO u'];
        yield 'commit' => ['COMMIT'];
        yield 'plsql block' => ['BEGIN NULL; END;'];
        yield 'plsql declare' => ['DECLARE x NUMBER; BEGIN NULL; END;'];
        yield 'procedure call' => ['CALL p()'];
        yield 'explain plan' => ['EXPLAIN PLAN FOR SELECT 1 FROM dual'];
        yield 'row locking' => ['SELECT * FROM t FOR UPDATE'];
        yield 'row locking with wait' => ['SELECT * FROM t FOR UPDATE NOWAIT'];
        yield 'empty statement' => ['   '];
        yield 'comment only' => ['-- rien du tout'];

        // Tentatives de contournement : la normalisation ne doit jamais laisser
        // passer une instruction masquee par un commentaire.
        yield 'write hidden behind a block comment' => ['/* SELECT */ DELETE FROM t'];
        yield 'write hidden behind a line comment' => ["-- SELECT 1 FROM dual\nDELETE FROM t"];
        yield 'write after a leading comment' => ["/*\n  SELECT 1 FROM dual\n*/\nUPDATE t SET x = 1"];

        // Plusieurs instructions dans une seule chaine.
        yield 'stacked statements' => ['SELECT 1 FROM dual; DELETE FROM t'];
        yield 'stacked statements with trailing semicolon' => ['SELECT 1 FROM dual; DELETE FROM t;'];

        // Litteraux non fermes : la requete ne peut pas etre analysee de facon
        // fiable, donc elle est refusee.
        yield 'unterminated string' => ["SELECT 'abc FROM dual"];
        yield 'unterminated block comment' => ['SELECT 1 FROM dual /* oups'];
        yield 'unterminated quoted identifier' => ['SELECT "col FROM dual'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideAllowedStatements(): iterable
    {
        yield 'simple select' => ['SELECT 1 FROM dual'];
        yield 'lowercase select' => ['select 1 from dual'];
        yield 'common table expression' => ['WITH t AS (SELECT 1 AS x FROM dual) SELECT x FROM t'];
        yield 'parenthesised union' => ['(SELECT 1 FROM dual) UNION (SELECT 2 FROM dual)'];
        yield 'trailing semicolon' => ['SELECT 1 FROM dual;'];

        // Faux positifs a eviter absolument : un mot-cle interdit peut
        // legitimement apparaitre dans un libelle, un commentaire ou un nom de
        // colonne. Le refuser bloquerait des requetes metier valides.
        yield 'keyword inside a string literal' => ["SELECT 'DELETE' AS libelle FROM dual"];
        yield 'keyword inside a comment' => ['/* ne jamais faire de DELETE ici */ SELECT 1 FROM dual'];
        yield 'keyword as quoted identifier' => ['SELECT "DELETE" FROM t'];
        yield 'keyword inside an alternative literal' => ["SELECT q'[DROP TABLE t]' AS x FROM dual"];
        yield 'keyword inside a braced alternative literal' => ["SELECT q'{TRUNCATE TABLE t}' AS x FROM dual"];
        yield 'suffixed column names' => ['SELECT update_date, create_user, deleted_flag FROM t'];
        yield 'prefixed column names' => ['SELECT lockable, created, inserted_at, updates FROM t'];
        yield 'escaped quote inside a literal' => ["SELECT 'l''impaye' AS x FROM dual"];
        yield 'aggregate over several lines' => ["SELECT\n  agence,\n  COUNT(*) AS nb\nFROM logements\nGROUP BY agence"];
    }

    public function testTheRejectedStatementIsCarriedByTheException(): void
    {
        try {
            $this->guard->assertIsReadOnly('DELETE FROM t');
            self::fail('Une exception etait attendue.');
        } catch (WriteOperationBlockedException $exception) {
            self::assertSame('DELETE FROM t', $exception->sql);
            self::assertStringContainsString('DELETE', $exception->getMessage());
        }
    }

    public function testIsReadOnlyDoesNotThrow(): void
    {
        self::assertTrue($this->guard->isReadOnly('SELECT 1 FROM dual'));
        self::assertFalse($this->guard->isReadOnly('DELETE FROM t'));
    }

    public function testAccessMaintenanceUpdateIsAllowed(): void
    {
        $sql = <<<'SQL'
            UPDATE ACCESS_USER_INDICATIS
            SET AGENCE = :agence, IS_ADMIN = 1, IS_ACTIVE = 1, DATE_MAJ = SYSDATE
            WHERE CODE_UTI = :code_uti
            SQL;

        $this->guard->assertIsAccessMaintenance($sql);
        self::assertTrue($this->guard->isAccessMaintenance($sql));
    }

    public function testAccessMaintenanceRejectsOtherTables(): void
    {
        $this->expectException(WriteOperationBlockedException::class);

        $this->guard->assertIsAccessMaintenance('UPDATE MGUTI SET MGUTI_ETA = \'I\' WHERE MGUTI_COD = \'X\'');
    }
}
