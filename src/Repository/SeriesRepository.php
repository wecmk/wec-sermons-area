<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Series;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Series>
 */
class SeriesRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Series::class);
    }

    /**
     * @return Series[]
     */
    public function findByIsPublic(bool $isPublic): array
    {
        return $this->findBy(['isPublic' => $isPublic], ['startDate' => 'DESC']);
    }

    /**
     * @return Series[]
     */
    public function findAllByQuery(string $query): array
    {
        return $this->createQueryBuilder('r')
            ->where('r.id = :exact')
            ->orWhere('r.uuid LIKE :like')
            ->orWhere('r.name LIKE :like')
            ->setParameter('exact', $query)
            ->setParameter('like', '%' . $query . '%')
            ->getQuery()
            ->execute();
    }
}
