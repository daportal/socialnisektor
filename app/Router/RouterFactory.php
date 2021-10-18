<?php

declare(strict_types=1);

namespace App\Router;

use Nette\Application\Routers\RouteList;
use Nette\Routing\Route;
use Nette\StaticClass;

final class RouterFactory
{
	use StaticClass;

	public static function createRouter(): RouteList
	{
		$router = new RouteList;

        $router->addRoute('sitemap.xml', 'Sitemap:default');

        $router->addRoute('/pricing', 'Homepage:pricing');
        $router->addRoute('/terms', 'Homepage:terms');
        $router->addRoute('/cookies', 'Homepage:cookies');
        $router->addRoute('/privacy-policy', 'Homepage:privacyPolicy');
        $router->addRoute('/promo', 'Sign:promo');

        $router->addRoute('pracovni-nabidky-<region>', [
            'presenter' => 'Homepage',
            'action' => 'default',
            'region' => [
                Route::FILTER_IN => 'Nette\Utils\Strings::webalize',
                Route::FILTER_OUT => 'Nette\Utils\Strings::webalize'
            ]
        ]);

        $router->addRoute('/d/<id>', 'Homepage:detail', $router::ONE_WAY);

        $router->addRoute('/detail/<slug>/<id>', [
            'presenter' => 'Homepage',
            'action' => 'detail',
            'slug' => [
                Route::FILTER_OUT => 'Nette\Utils\Strings::webalize'
            ]
        ]);

        $router->addRoute('/spolecnost/<name>/<ic>', 'Directory:office', $router::ONE_WAY);

        $router->addRoute('/advokat-pravnik/<name>/<ic>', [
            'presenter' => 'Directory',
            'action' => 'office',
            'name' => [
                Route::FILTER_IN => 'Nette\Utils\Strings::webalize',
                Route::FILTER_OUT => 'Nette\Utils\Strings::webalize'
            ]
        ]);

        $router->withModule('Administration')
            ->addRoute('administration/<presenter>/<action>[/<id>]', 'Dashboard:default');

		$router->addRoute('<presenter>/<action>[/<id>]', 'Homepage:default');

		return $router;
	}
}
