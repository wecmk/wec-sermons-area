<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\AttachmentMetadata;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;

/**
 * @extends ServiceEntityRepository<AttachmentMetadata>
 */
class AttachmentMetadataRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AttachmentMetadata::class);
    }

    public function findOneWithRelationsByUuid(UuidInterface|string $uuid): ?AttachmentMetadata
    {
        $parsedUuid = is_string($uuid) ? Uuid::fromString($uuid) : $uuid;

        return $this->createWithRelationsQueryBuilder('a')
            ->where('a.uuid = :uuid')
            ->setParameter('uuid', $parsedUuid, 'uuid')
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findOneWithRelationsById(int $id): ?AttachmentMetadata
    {
        return $this->createWithRelationsQueryBuilder('a')
            ->where('a.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    private function createWithRelationsQueryBuilder(string $alias = 'a'): QueryBuilder
    {
        return $this->createQueryBuilder($alias)
            ->leftJoin($alias . '.event', 'event')
            ->addSelect('event')
            ->leftJoin($alias . '.type', 'type')
            ->addSelect('type');
    }
}
