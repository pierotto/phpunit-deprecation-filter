<?php

declare(strict_types=1);

namespace App;

use Vendor\Database\OldClass;
use Vendor\Database\QueryBuilder;

final class Report
{
    public function callDirect(): void
    {
        new QueryBuilder()->oldDirect();
    }

    public function callThroughHelper(): void
    {
        new QueryBuilder()->oldThroughHelper();
    }

    public function loadOldClass(): void
    {
        new OldClass();
    }
}
