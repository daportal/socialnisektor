<?php declare(strict_types = 1);

namespace App\Models\Database;

use Doctrine\ORM\Mapping\DefaultEntityListenerResolver;
use Nette\DI\Container;

class ListenerResolver extends DefaultEntityListenerResolver
{

	public function __construct(private Container $container)
	{
	}

	public function resolve($className)
	{
		return $this->container->getByType($className);
	}

}
