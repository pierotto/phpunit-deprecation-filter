<?php

declare(strict_types=1);

namespace Doctrine\ORM\Query;

use Doctrine\Deprecations\Deprecation;

final class Parser
{
    public function parse(string $dql): void
    {
        Deprecation::trigger('doctrine/orm', 'https://example.com/dql', 'Deprecated syntax in "%s".', $dql);
    }
}
