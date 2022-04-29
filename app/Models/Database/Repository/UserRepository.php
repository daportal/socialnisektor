<?php declare(strict_types = 1);

namespace App\Models\Database\Repository;

use App\Models\Database\Entity\User;

/**
 * @method User|NULL find($id, ?int $lockMode = NULL, ?int $lockVersion = NULL)
 * @method User|NULL findOneBy(array $criteria, array $orderBy = NULL)
 * @method User[] findAll()
 * @method User[] findBy(array $criteria, array $orderBy = NULL, ?int $limit = NULL, ?int $offset = NULL)
 * @extends AbstractRepository<User>
 */
class UserRepository extends AbstractRepository
{

	public function findOneByEmail(string $email): ?User
	{
		return $this->findOneBy(['email' => $email]);
	}

    public function findByEmail(string $term)
    {
        $qb = $this->getEntityManager()->createQueryBuilder();

        $qb->select('u')
            ->from(User::class, 'u')
            ->where($qb->expr()->like('u.email', ':term'))
            ->orderBy('u.registered', 'desc')
            ->setParameter('term', "%$term%");

        return $qb->getQuery()->getResult();
    }

}
