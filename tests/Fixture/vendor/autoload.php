<?php

declare(strict_types=1);

use Composer\Autoload\ClassLoader;

$loader = new ClassLoader(__DIR__);
$loader->addPsr4('App\\', __DIR__ . '/../src');
$loader->addPsr4('Acme\\Shared\\', __DIR__ . '/acme/shared/src');
$loader->addPsr4('Vendor\\Blog\\', __DIR__ . '/vendor/blog/src');
$loader->addPsr4('Vendor\\Database\\', __DIR__ . '/vendor/database/src');
$loader->addPsr4('Vendor\\Paginator\\', __DIR__ . '/vendor/paginator/src');
$loader->addPsr4('Vendor\\Theme\\', __DIR__ . '/vendor/theme/src');
$loader->addPsr4('Doctrine\\ORM\\', __DIR__ . '/doctrine/orm/src');
$loader->addPsr4('Pierotto\\PHPUnitDeprecationFilter\\', __DIR__ . '/pierotto/phpunit-deprecation-filter/src');
$loader->register(true);
