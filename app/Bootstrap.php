<?php

declare(strict_types=1);

namespace App;

use Nette\Bootstrap\Configurator;

class Bootstrap
{

    public static function boot(): Configurator
    {
        $configurator = new Configurator;

        $ips = ['89.177.166.66', '213.29.241.59'];

        if (
            isset($_SERVER['HTTP_X_FORWARDED_FOR']) &&
            count(array_intersect(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']), $ips)) > 0 &&
            isset($_COOKIE['nette-debug']) && $_COOKIE['nette-debug'] === 'secret'
        ) {
            $configurator->setDebugMode(true);
        }

        $configurator->enableTracy(__DIR__ . '/../log');

        $configurator->setTimeZone('Europe/Prague');
        $configurator->setTempDirectory(__DIR__ . '/../temp');

        $configurator->createRobotLoader()
            ->addDirectory(__DIR__)
            ->register();

        $configurator->addConfig(__DIR__ . '/../config/common.neon');
        $configurator->addConfig(__DIR__ . '/../config/local.neon');

        $configurator->addDynamicParameters(getenv());

        return $configurator;
    }

}
