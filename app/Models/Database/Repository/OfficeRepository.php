<?php

declare(strict_types=1);

namespace App\Models\Database\Repository;

use App\Models\Database\Entity\Office;

/**
 * @method Office|NULL find($id, ?int $lockMode = NULL, ?int $lockVersion = NULL)
 * @method Office|NULL findOneBy(array $criteria, array $orderBy = NULL)
 * @method Office[] findAll()
 * @method Office[] findBy(array $criteria, array $orderBy = NULL, ?int $limit = NULL, ?int $offset = NULL)
 * @extends AbstractRepository<Office>
 */
class OfficeRepository extends AbstractRepository
{

    public function findByFirstLetter(string $letter)
    {
        $qb = $this->getEntityManager()->createQueryBuilder();

        $qb->select('o')
            ->from(Office::class, 'o')
            ->andWhere($qb->expr()->neq('o.form',':form' ))
            ->andWhere($qb->expr()->like($qb->expr()->lower('o.name'), ':letter'))
            ->orderBy('o.name', 'asc')
            ->setParameter('form', 'individuální')
            ->setParameter('letter', "$letter%");

        return $qb->getQuery()->getResult();
    }

    public function findByRating()
    {
        $qb = $this->getEntityManager()->createQueryBuilder();

        $qb->select('o')
            ->from(Office::class, 'o')
            ->andWhere($qb->expr()->neq('o.form',':form' ))
            ->addOrderBy('o.google.rating', 'desc')
            ->addOrderBy('o.google.ratingCount', 'desc')
            ->setParameter('form', 'individuální');

        return $qb->getQuery()->getResult();
    }

}