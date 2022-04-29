<?php declare(strict_types = 1);

namespace App\Models\Database\Repository;

use App\Models\Database\Entity\Listing;
use Nette\Utils\DateTime;

/**
 * @method Listing|NULL find($id, ?int $lockMode = NULL, ?int $lockVersion = NULL)
 * @method Listing|NULL findOneBy(array $criteria, array $orderBy = NULL)
 * @method Listing[] findAll()
 * @method Listing[] findBy(array $criteria, array $orderBy = NULL, ?int $limit = NULL, ?int $offset = NULL)
 * @extends AbstractRepository<Listing>
 */
class ListingRepository extends AbstractRepository
{

	public function findByType(?int $type)
	{
		$qb = $this->getEntityManager()->createQueryBuilder();

		$qb->select('l')
			->from(Listing::class, 'l')
			->andWhere($qb->expr()->gte('l.promoted', ':date'))
			->andWhere($qb->expr()->isNotNull('l.promoted'))
			->andWhere($qb->expr()->eq('l.type', ':type'))
			->orderBy('l.promoted', 'desc')
			->setParameter('date', new DateTime())
			->setParameter('type', $type);

		return $qb->getQuery()->getResult();
	}

    public function findByIc(int $ic)
    {
        $qb = $this->getEntityManager()->createQueryBuilder();

        $qb->select('l')
            ->from(Listing::class, 'l')
            ->join('l.user', 'u')
            ->andWhere($qb->expr()->isNotNull('u.ic'))
            ->andWhere($qb->expr()->eq('u.ic', ':ic'))
            ->setParameter('ic', $ic);

        return $qb->getQuery()->getResult();
    }

}
