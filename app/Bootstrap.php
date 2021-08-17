<?php

declare(strict_types=1);

namespace App;

use Nette\Configurator;


class Bootstrap
{
    const ALLOWED_IPS = ['90.178.21.210'];

    public static function boot(): Configurator
	{
		$configurator = new Configurator;

        $ip = $_SERVER['HTTP_X_REAL_IP'] ?? ($_SERVER['REMOTE_ADDR'] ?? '');

        if(isset($_COOKIE['nette-debug']) && is_string($_COOKIE['nette-debug']) && in_array($ip, self::ALLOWED_IPS)){
            $configurator->setDebugMode(true);
        } else {
            $configurator->setDebugMode(false);
        }

		$configurator->enableTracy(__DIR__ . '/../log');

		$configurator->setTimeZone('Europe/Prague');
		$configurator->setTempDirectory(__DIR__ . '/../temp');

		$configurator->createRobotLoader()
			->addDirectory(__DIR__)
			->register();

		$configurator->addConfig(__DIR__ . '/config/common.neon');
		$configurator->addConfig(__DIR__ . '/config/local.neon');

        \Sentry\init(['dsn' => 'https://1d8001fef67c4428a75ff13396f54a5c@o694795.ingest.sentry.io/5775246' ]);

    	return $configurator;
	}
}
