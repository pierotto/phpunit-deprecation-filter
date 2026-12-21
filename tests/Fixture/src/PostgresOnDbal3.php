<?php

declare(strict_types=1);

namespace App;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;

/**
 * Doctrine recognises DBAL 3 by the method on the platform.
 */
final class PostgresOnDbal3 extends Connection
{
    public function getDatabasePlatform(): AbstractPlatform
    {
        return new class extends PostgreSQLPlatform {
            public function getIdentitySequenceName(): string
            {
                return 'id_seq';
            }
        };
    }
}
