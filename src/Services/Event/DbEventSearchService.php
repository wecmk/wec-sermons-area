<?php

declare(strict_types=1);

namespace App\Services\Event;

use App\Entity\Event;
use App\Entity\Series;
use App\Repository\EventRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Ramsey\Uuid\UuidInterface;

/*
 * @author Samuel Pearce <samuel.pearce@open.ac.uk>
 */

class DbEventSearchService implements EventSearchService
{
    private readonly EventRepository $repository;

    public function __construct(private readonly EntityManagerInterface $em)
    {
        $this->repository = $this->em->getRepository(Event::class);
    }

    /**
     * @return Paginator<Event>
     */
    public function search(string $searchTerm, int $page = 1, int $limit = EventRepository::DEFAULT_SEARCH_LIMIT): Paginator
    {
        if ($searchTerm !== '*') {
            $searchTerm = '%' . $searchTerm . '%';
        }

        return $this->repository->search($searchTerm, $page, $limit);
    }

    /**
     * @return Paginator<Event>
     */
    public function findAllWithPagination(int $page, int $limit): Paginator
    {
        return $this->repository->findAllWithPagination($page, $limit);
    }

    /**
     * @return Event[]
     */
    public function searchBySeries(string $name): array
    {
        $series = $this->em->getRepository(Series::class)->findOneBy(['name' => $name]);
        if ($series === null) {
            return [];
        }

        return $this->repository->findBySeries($series);
    }

    /**
     * @return Event[]
     */
    public function searchBySeriesEntity(Series $series): array
    {
        return $this->repository->findBySeries($series);
    }

    /**
     * @return Event[]
     */
    public function searchBySeriesUuid(UuidInterface|string $uuid): array
    {
        $series = $this->em->getRepository(Series::class)->findOneBy(['uuid' => $uuid]);
        if ($series === null) {
            return [];
        }

        return $this->repository->findBySeries($series);
    }

    /**
     * @return Event[]
     */
    public function searchBySpeaker(string $name): array
    {
        return $this->repository->findBySpeaker($name);
    }
}
