<?php

declare(strict_types=1);

namespace App\Tests\Security\Access;

use App\Security\Access\AccessScopeBuilder;
use App\Security\Access\AgencyMapper;
use App\Security\Access\UserAccessRecord;
use PHPUnit\Framework\TestCase;

final class AccessScopeBuilderTest extends TestCase
{
    public function testAdminGetsGlobalRoleWithoutAgencyCodes(): void
    {
        $builder = new AccessScopeBuilder(new AgencyMapper([
            'AGENCE EST' => ['AEST'],
        ]));

        $scope = $builder->build(new UserAccessRecord(
            code: 'MFAHIM',
            agency: 'SIEGE',
            service: 'Administration',
            isAdmin: true,
            isActive: true,
        ));

        self::assertSame(['ROLE_ADMIN'], $scope['roles']);
        self::assertSame([], $scope['agencyCodes']);
    }

    public function testAgencyUserGetsMappedOracleCodes(): void
    {
        $builder = new AccessScopeBuilder(new AgencyMapper([
            'AGENCE EST' => ['AEST'],
        ]));

        $scope = $builder->build(new UserAccessRecord(
            code: 'DUPONT',
            agency: 'AGENCE EST',
            service: 'Location',
            isAdmin: false,
            isActive: true,
        ));

        self::assertSame(['ROLE_USER'], $scope['roles']);
        self::assertSame(['AEST'], $scope['agencyCodes']);
        self::assertSame(['LOCATION'], $scope['serviceCodes']);
    }
}
