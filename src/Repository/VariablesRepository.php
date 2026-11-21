<?php

namespace App\Repository;

use App\Entity\Variables;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Variables>
 */
class VariablesRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Variables::class);
    }

    public function findByName(string $name): Variables
    {
        /** @var Variables|null $value */
        $value = $this->createQueryBuilder('v')
            ->andWhere('v.name = :val')
            ->setParameter('val', $name)
            ->orderBy('v.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return $value ?? new Variables($name);
    }

    public function setByName(string $name, string|int $value, bool $persistImmediately = true): void
    {
        $variable = $this->findByName($name);
        $variable->setName($name);
        $variable->setValue((string) $value);

        $this->getEntityManager()->persist($variable);
        if ($persistImmediately) {
            $this->flush();
        }
    }

    public function flush(): void
    {
        $this->getEntityManager()->flush();
    }
}
