<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Event;
use App\Entity\Series;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Event>
 */
class EventRepository extends ServiceEntityRepository
{
    public const int DEFAULT_SEARCH_LIMIT = 50;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Event::class);
    }

    /**
     * @return Paginator<Event>
     */
    public function findAllWithPagination(int $currentPage = 1, int $limit = 10): Paginator
    {
        $query = $this->createWithRelationsQueryBuilder('s')
            ->orderBy('s.date', 'DESC')
            ->addOrderBy('s.apm', 'DESC')
            ->addOrderBy('s.id', 'DESC')
            ->getQuery();

        return $this->paginate($query, $currentPage, $limit);
    }

    /**
     * @return Paginator<Event>
     */
    public function search(string $searchTerms, int $currentPage = 1, int $limit = self::DEFAULT_SEARCH_LIMIT): Paginator
    {
        $query = $this->createWithRelationsQueryBuilder('e')
            ->leftJoin('e.series', 'searchSeries')
            ->where('e.date LIKE :search')
            ->orWhere('searchSeries.name LIKE :search')
            ->orWhere('e.reading LIKE :search')
            ->orWhere('e.title LIKE :search')
            ->orWhere('e.speaker LIKE :search')
            ->orWhere('e.shortId LIKE :search')
            ->orWhere('e.legacyId LIKE :search')
            ->orWhere('e.tags LIKE :search')
            ->setParameter('search', $searchTerms)
            ->orderBy('e.date', 'DESC')
            ->addOrderBy('e.apm', 'DESC')
            ->addOrderBy('e.id', 'DESC')
            ->getQuery();

        return $this->paginate($query, $currentPage, $limit);
    }

    /**
     * @param Query<mixed, Event> $dql
     * @return Paginator<Event>
     */
    public function paginate(Query $dql, int $page = 1, int $limit = 5): Paginator
    {
        $safePage = max(1, $page);
        $safeLimit = max(1, $limit);

        $paginator = new Paginator($dql, fetchJoinCollection: true);

        $paginator->getQuery()
            ->setFirstResult($safeLimit * ($safePage - 1))
            ->setMaxResults($safeLimit);

        return $paginator;
    }

    /**
     * Gets Sunday services matching the given relative date string.
     *
     * @param string $dateString a date string in \DateTime format such as 'last sunday' or 'next sunday'. Time component is ignored
     * @return Event[]
     */
    public function servicesByDate(string $dateString): array
    {
        $date = new \DateTime();
        $date->modify($dateString);
        $date->setTime(0, 0, 0);

        return $this->createQueryBuilder('event')
            ->leftJoin('event.series', 'series')
            ->addSelect('series')
            ->where('event.date = :date')
            ->setParameter('date', $date)
            ->orderBy('event.date', 'ASC')
            ->addOrderBy('event.apm', 'ASC')
            ->getQuery()
            ->execute();
    }

    /**
     * @return Event[]
     */
    public function findAllPublicEvents(): array
    {
        return $this->createWithRelationsQueryBuilder('event')
            ->where('series.isPublic = :isPublic')
            ->orWhere('event.isPublic = :isPublic')
            ->setParameter('isPublic', true)
            ->orderBy('series.name', 'ASC')
            ->addOrderBy('event.date', 'DESC')
            ->addOrderBy('event.apm', 'DESC')
            ->getQuery()
            ->execute();
    }

    /**
     * @return Event[]
     */
    public function findBySeries(Series $series, string $order = 'ASC', ?int $maxResults = null): array
    {
        $normalizedOrder = strtoupper($order) === 'DESC' ? 'DESC' : 'ASC';

        $qb = $this->createWithRelationsQueryBuilder('event')
            ->innerJoin('event.series', 'filterSeries', 'WITH', 'filterSeries = :series')
            ->setParameter('series', $series)
            ->orderBy('event.date', $normalizedOrder)
            ->addOrderBy('event.apm', $normalizedOrder)
            ->addOrderBy('event.id', $normalizedOrder);

        if ($maxResults !== null) {
            return iterator_to_array($this->paginate($qb->getQuery(), 1, $maxResults), false);
        }

        return $qb->getQuery()->execute();
    }

    /**
     * @return Event[]
     */
    public function findBySpeaker(string $speaker): array
    {
        return $this->createWithRelationsQueryBuilder('event')
            ->where('event.speaker = :speaker')
            ->setParameter('speaker', $speaker)
            ->orderBy('event.date', 'DESC')
            ->addOrderBy('event.apm', 'DESC')
            ->addOrderBy('event.id', 'DESC')
            ->getQuery()
            ->execute();
    }

    private function createWithRelationsQueryBuilder(string $alias = 'e'): QueryBuilder
    {
        return $this->createQueryBuilder($alias)
            ->leftJoin($alias . '.series', 'series')
            ->addSelect('series')
            ->leftJoin($alias . '.attachmentMetadata', 'attachmentMetadata')
            ->addSelect('attachmentMetadata')
            ->leftJoin('attachmentMetadata.type', 'attachmentType')
            ->addSelect('attachmentType');
    }
}
