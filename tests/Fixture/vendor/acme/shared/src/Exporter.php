<?php

declare(strict_types=1);

namespace Acme\Shared;

use Vendor\Database\QueryBuilder;

final class Exporter
{
    public function export(): void
    {
        new QueryBuilder()->oldThroughHelper();
    }
}
