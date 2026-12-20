<?php

declare(strict_types=1);

namespace Vendor\Paginator;

use Doctrine\ORM\Query\Parser;
use Vendor\Database\OldClass;
use Vendor\Database\QueryBuilder;

final class Paginator
{
    public function callDatabase(): void
    {
        new QueryBuilder()->oldThroughHelper();
    }

    public function loadOldClass(): void
    {
        new OldClass();
    }

    public function runQuery(string $dql): void
    {
        new Parser()->parse($dql);
    }
}
