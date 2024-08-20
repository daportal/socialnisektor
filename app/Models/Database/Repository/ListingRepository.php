<?php declare(strict_types = 1);

namespace App\Models\Database\Repository;

use App\Models\Database\Entity\Listing;
use App\Models\Database\Entity\ListingContractType;
use App\Models\Database\Entity\ListingJobType;
use App\Models\Database\Entity\ListingPlace;
use App\Models\Database\Entity\ListingStat;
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

    public function countByType(?ListingPlace $place, ?ListingJobType $jobType = null, ?ListingContractType $contractType = null)
    {
        $qb = $this->getEntityManager()->createQueryBuilder();

        $qb->select('count(l)')
            ->from(Listing::class, 'l')
            ->join('l.user', 'u')
            ->andWhere($qb->expr()->eq('u.verified', true))
            ->andWhere($qb->expr()->eq('l.place', ':place'))
            ->setParameter('place', $place);

        if ($jobType) {
            $qb->andWhere($qb->expr()->eq('l.type', ':type'))
                ->setParameter('type', $jobType);
        }

        if ($contractType) {
            $qb->andWhere($qb->expr()->eq('l.contractType', ':contract'))
                ->setParameter('contract', $contractType);
        }

        return $qb->getQuery()->getSingleScalarResult();
    }

	public function findByType(?ListingPlace $place, ?ListingJobType $jobType = null, ?ListingContractType $contractType = null, bool $premium = false, string $orderBy = 'l.promoted', string $orderType = 'desc', int $limit = 12, int $offset = 0)
	{
		$qb = $this->getEntityManager()->createQueryBuilder();

		$qb->select('l')
			->from(Listing::class, 'l')
            ->join('l.user', 'u')
            ->andWhere($qb->expr()->eq('u.verified', true))
			->andWhere($qb->expr()->eq('l.place', ':place'))
			->orderBy($orderBy, $orderType)
			->setParameter('place', $place)
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ($premium) {
            $qb->andWhere($qb->expr()->gte('l.promoted', ':date'))
                ->andWhere($qb->expr()->isNotNull('l.promoted'))
                ->setParameter('date', new DateTime());
        }

        if ($jobType) {
            $qb->andWhere($qb->expr()->eq('l.type', ':type'))
                ->setParameter('type', $jobType);
        }

        if ($contractType) {
            $qb->andWhere($qb->expr()->eq('l.contractType', ':contract'))
                ->setParameter('contract', $contractType);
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

    public function getStats(int $listingId): ?int
    {
        $qb = $this->getEntityManager()->createQueryBuilder();

        $listing = $this->getEntityManager()->getRepository(Listing::class)->find($listingId);

        $qb->select('SUM(s.views)')
            ->from(ListingStat::class, 's')
            ->andWhere($qb->expr()->eq('s.listing', ':listing'))
            ->setParameter('listing', $listing);

        return intval($qb->getQuery()->getSingleScalarResult());
    }

    public function get48hStats(int $listingId): ?int
    {
        $qb = $this->getEntityManager()->createQueryBuilder();

        $listing = $this->getEntityManager()->getRepository(Listing::class)->find($listingId);

        $date = new DateTime();
        $date->sub(new \DateInterval('PT48H'));

        $qb->select('SUM(s.views)')
            ->from(ListingStat::class, 's')
            ->andWhere($qb->expr()->eq('s.listing', ':listing'))
            ->andWhere($qb->expr()->gte('s.date', ':date'))
            ->setParameter('listing', $listing)
            ->setParameter('date', $date);

        return intval($qb->getQuery()->getSingleScalarResult());
    }

    public function get3dStats(int $listingId): ?int
    {
        $qb = $this->getEntityManager()->createQueryBuilder();

        $listing = $this->getEntityManager()->getRepository(Listing::class)->find($listingId);

        $date = new DateTime();
        $date->sub(new \DateInterval('P3D'));

        $qb->select('SUM(s.views)')
            ->from(ListingStat::class, 's')
            ->andWhere($qb->expr()->eq('s.listing', ':listing'))
            ->andWhere($qb->expr()->gte('s.date', ':date'))
            ->setParameter('listing', $listing)
            ->setParameter('date', $date);

        return intval($qb->getQuery()->getSingleScalarResult());
    }

    public function get7dStats(int $listingId): ?int
    {
        $qb = $this->getEntityManager()->createQueryBuilder();

        $listing = $this->getEntityManager()->getRepository(Listing::class)->find($listingId);

        $date = new DateTime();
        $date->sub(new \DateInterval('P7D'));

        $qb->select('SUM(s.views)')
            ->from(ListingStat::class, 's')
            ->andWhere($qb->expr()->eq('s.listing', ':listing'))
            ->andWhere($qb->expr()->gte('s.date', ':date'))
            ->setParameter('listing', $listing)
            ->setParameter('date', $date);

        return intval($qb->getQuery()->getSingleScalarResult());
    }

}
