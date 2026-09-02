<?php

declare(strict_types=1);

namespace App\Tests\Security\Access;

use App\Security\Access\AgencyMapper;
use PHPUnit\Framework\TestCase;

final class AgencyMapperTest extends TestCase
{
    private AgencyMapper $mapper;

    protected function setUp(): void
    {
        $this->mapper = new AgencyMapper([
            'SIEGE' => [],
            'AGENCE EST' => ['AEST'],
            'AGENCE NORD-EST' => ['ANEST'],
            'AGENCE NORD EST' => ['ANEST'],
            'AGENCE NORD' => ['ANORD'],
            'AGENCE SUD' => ['ASUD'],
        ]);
    }

    public function testMapsAgencyLabelsToOracleCodes(): void
    {
        self::assertSame(['AEST'], $this->mapper->toOracleCodes('AGENCE EST'));
        self::assertSame(['ANEST'], $this->mapper->toOracleCodes('AGENCE NORD-EST'));
        self::assertSame(['ANORD'], $this->mapper->toOracleCodes('AGENCE NORD'));
        self::assertSame(['ASUD'], $this->mapper->toOracleCodes('AGENCE SUD'));
    }

    public function testSiegeAndEmptyAgencyReturnNoCodes(): void
    {
        self::assertSame([], $this->mapper->toOracleCodes('SIEGE'));
        self::assertSame([], $this->mapper->toOracleCodes(null));
    }
}
