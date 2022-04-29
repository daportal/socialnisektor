<?php declare(strict_types = 1);

namespace App\Models\Database;

use App\Models\Database\Repository\AbstractRepository;
use Doctrine\Persistence\ObjectRepository;
use Nettrine\ORM\EntityManagerDecorator;

class EntityManager extends EntityManagerDecorator
{

    use TRepositories;

    /**
     * @internal
     */
    public function getRepository($className): ObjectRepository|AbstractRepository
    {
        return parent::getRepository($className);
    }
}
