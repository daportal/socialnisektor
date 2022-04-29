<?php declare(strict_types = 1);

namespace App\Models\Database;

use App\Models\Database\Entity\Listing;
use App\Models\Database\Entity\Office;
use App\Models\Database\Entity\User;
use Doctrine\ORM\EntityRepository;

/**
 * @mixin EntityManager
 */
trait TRepositories
{

	public function getUserRepository(): EntityRepository
	{
		return $this->getRepository(User::class);
	}

    public function getListingsRepository(): EntityRepository
    {
        return $this->getRepository(Listing::class);
    }

    public function getOfficeRepository(): EntityRepository
    {
        return $this->getRepository(Office::class);
    }

}
