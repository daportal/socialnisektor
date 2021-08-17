<?php

declare(strict_types=1);

namespace App;

use Nette\Configurator;


class Bootstrap
{
	public static function boot(): Configurator
	{
        //$_SERVER['HTTPS'] = 'on';
        //$_SERVER['SERVER_PORT'] = '443';

		$configurator = new Configurator;

		$configurator->setDebugMode('secret@90.178.21.210'); // enable for your remote IP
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
