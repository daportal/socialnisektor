<?php

declare(strict_types=1);

namespace App;

use Nette\Configurator;

class Bootstrap
{

    public static function boot(): Configurator
    {
        $configurator = new Configurator;

        $ips = ['83.208.44.54', '78.102.24.93', '90.178.21.210'];

        if (isset($_SERVER['HTTP_X_FORWARDED_FOR']) &&
            in_array($_SERVER['HTTP_X_FORWARDED_FOR'], $ips) &&
            $_COOKIE['nette-debug'] === 'secret'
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
