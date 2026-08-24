<?php

declare(strict_types=1);

namespace App\Tests\Security\Scope;

use App\Security\Scope\DataScope;
use App\Security\Scope\OutOfScopeException;
use PHPUnit\Framework\TestCase;

final class DataScopeTest extends TestCase
{
    public function testCodesAreNormalizedAndDeduplicated(): void
    {
        $scope = DataScope::restrictedTo([' paris ', 'PARIS', 'lyon', ''], ['gestion']);

        self::assertSame(['LYON', 'PARIS'], $scope->agencyCodes);
        self::assertSame(['GESTION'], $scope->serviceCodes);
    }

    public function testAnUnrestrictedScopeAllowsEverything(): void
    {
        $scope = DataScope::unrestricted();

        self::assertTrue($scope->allowsAgency('NIMPORTE_QUOI'));
        self::assertTrue($scope->allowsService('NIMPORTE_QUOI'));
        self::assertFalse($scope->isEmpty());
    }

    /**
     * Distinction essentielle : un perimetre vide interdit tout, alors qu'un
     * perimetre global autorise tout. Les confondre reviendrait a produire une
     * clause IN vide, qui ne filtre rien.
     */
    public function testAnEmptyScopeIsNotAnUnrestrictedScope(): void
    {
        $scope = DataScope::restrictedTo([], []);

        self::assertTrue($scope->isEmpty());
        self::assertFalse($scope->unrestricted);
        self::assertFalse($scope->allowsAgency('PARIS'));
    }

    public function testAScopeCannotBeWidened(): void
    {
        $scope = DataScope::restrictedTo(['PARIS'], ['GESTION']);

        $this->expectException(OutOfScopeException::class);

        $scope->restrictTo(['LYON'], []);
    }

    public function testAScopeCanBeNarrowed(): void
    {
        $scope = DataScope::restrictedTo(['PARIS', 'LYON'], ['GESTION', 'RECOUVREMENT']);

        $narrowed = $scope->restrictTo(['LYON'], ['GESTION']);

        self::assertSame(['LYON'], $narrowed->agencyCodes);
        self::assertSame(['GESTION'], $narrowed->serviceCodes);
    }

    public function testNarrowingAnUnrestrictedScopeProducesARestrictedOne(): void
    {
        $narrowed = DataScope::unrestricted()->restrictTo(['PARIS'], []);

        self::assertFalse($narrowed->unrestricted);
        self::assertSame(['PARIS'], $narrowed->agencyCodes);
    }

    public function testAnEmptyRequestKeepsTheExistingScope(): void
    {
        $scope = DataScope::restrictedTo(['PARIS', 'LYON'], ['GESTION']);

        $narrowed = $scope->restrictTo([], []);

        self::assertSame(['LYON', 'PARIS'], $narrowed->agencyCodes);
        self::assertSame(['GESTION'], $narrowed->serviceCodes);
    }

    public function testTheFingerprintIsStableAndOrderIndependent(): void
    {
        $first = DataScope::restrictedTo(['PARIS', 'LYON'], ['GESTION']);
        $second = DataScope::restrictedTo(['lyon', 'paris'], ['GESTION']);

        self::assertSame($first->fingerprint(), $second->fingerprint());
        self::assertNotSame($first->fingerprint(), DataScope::unrestricted()->fingerprint());
    }
}
