<?php

declare(strict_types=1);

namespace Vendor\Database;

use Doctrine\Deprecations\Deprecation;

final class QueryBuilder
{
    public function oldDirect(): void
    {
        \trigger_deprecation('vendor/database', '1.0', 'oldDirect() is deprecated.');
    }

    public function oldThroughHelper(): void
    {
        $this->report();
    }

    public function oldPhp(): void
    {
        \utf8_encode('a');
    }

    private function report(): void
    {
        Deprecation::trigger('vendor/database', 'https://example.com/old', 'oldThroughHelper() is deprecated.');
    }
}
