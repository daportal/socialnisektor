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

    public function countByType(?int $type, ?string $region = null)
    {
        $qb = $this->getEntityManager()->createQueryBuilder();

        $qb->select('count(l)')
            ->from(Listing::class, 'l')
            ->join('l.user', 'u')
            ->andWhere($qb->expr()->eq('u.verified', true))
            ->andWhere($qb->expr()->eq('l.type', ':type'))
            ->setParameter('type', $type);

        if ($region) {
            $qb->andWhere($qb->expr()->eq('l.place', ':region'))
                ->setParameter('region', $region);
        }

        return $qb->getQuery()->getSingleScalarResult();
    }

	public function findByType(?int $type, bool $premium = false, ?string $region = null, string $orderBy = 'l.promoted', string $orderType = 'desc', int $limit = 10, int $offset = 0)
	{
		$qb = $this->getEntityManager()->createQueryBuilder();

		$qb->select('l')
			->from(Listing::class, 'l')
            ->join('l.user', 'u')
            ->andWhere($qb->expr()->eq('u.verified', true))
			->andWhere($qb->expr()->eq('l.type', ':type'))
			->orderBy($orderBy, $orderType)
			->setParameter('type', $type)
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ($premium) {
            $qb->andWhere($qb->expr()->gte('l.promoted', ':date'))
                ->andWhere($qb->expr()->isNotNull('l.promoted'))
                ->setParameter('date', new DateTime());
        }

        if ($region) {
            $qb->andWhere($qb->expr()->eq('l.place', ':region'))
                ->setParameter('region', $region);
        }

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

    public function findExpired()
    {
        $qb = $this->getEntityManager()->createQueryBuilder();

        $qb->select('l')
            ->from(Listing::class, 'l')
            ->andWhere($qb->expr()->isNotNull('l.promoted'))
            ->andWhere($qb->expr()->lt('l.promoted', ':date'))
            ->setParameter('date', new DateTime());

        return $qb->getQuery()->getResult();
    }

}
