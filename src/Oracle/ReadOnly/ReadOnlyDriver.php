<?php

declare(strict_types=1);

namespace App\Oracle\ReadOnly;

use Doctrine\DBAL\Driver;
use Doctrine\DBAL\Driver\Connection as DriverConnection;
use Doctrine\DBAL\Driver\Middleware\AbstractDriverMiddleware;
use SensitiveParameter;

final class ReadOnlyDriver extends AbstractDriverMiddleware
{
    public function __construct(
        Driver $wrappedDriver,
        private readonly SqlGuard $guard,
    ) {
        parent::__construct($wrappedDriver);
    }

    /**
     * {@inheritDoc}
     */
    public function connect(
        #[SensitiveParameter]
        array $params,
    ): DriverConnection {
        return new ReadOnlyConnection(parent::connect($params), $this->guard);
    }
}
