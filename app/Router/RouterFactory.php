<?php

declare(strict_types=1);

namespace App\Router;

use App\Models\Listings;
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

        $router->addRoute('/dotazník', 'Homepage:dotaznik', $router::ONE_WAY);
        $router->addRoute('/dotaznik', 'Homepage:dotaznik');
        $router->addRoute('/pricing', 'Homepage:pricing');
        $router->addRoute('/terms', 'Homepage:terms');
        $router->addRoute('/cookies', 'Homepage:cookies');
        $router->addRoute('/privacy-policy', 'Homepage:privacyPolicy');
        $router->addRoute('/promo', 'Sign:promo');

        $router->addRoute('/seznam-advokatnich-kancelari', [
            'presenter' => 'Directory',
            'action' => 'list',
            'sort' => 'alphabet'
        ]);
        $router->addRoute('/hodnoceni-advokatnich-kancelar', [
            'presenter' => 'Directory',
            'action' => 'list',
            'sort' => 'rating'
        ]);

        $router->addRoute('pracovni-nabidky/<type>-<typeLabel>[/<region>]', [
            'presenter' => 'Homepage',
            'action' => 'archive',
            'typeLabel' => [
                Route::FILTER_OUT => 'Nette\Utils\Strings::webalize'
            ],
            'region' => [
                Route::FILTER_OUT => 'Nette\Utils\Strings::webalize',
                Route::FILTER_IN => function ($region) {
                    return Listings::REGIONS[array_search($region, Listings::REGIONS_TRANSFORMED)];
                }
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

        $router->addRoute('/blog/<slug>', [
            'presenter' => 'Blog',
            'action' => 'detail',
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
