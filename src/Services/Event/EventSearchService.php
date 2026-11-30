<?php

declare(strict_types=1);

namespace App\Services\Event;

use App\Entity\Event;
use App\Entity\Series;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Ramsey\Uuid\UuidInterface;

interface EventSearchService
{
    /**
     * @return Paginator<Event>
     */
    public function findAllWithPagination(int $page, int $limit): Paginator;

    /**
     * @return Paginator<Event>
     */
    public function search(string $searchTerm, int $page = 1, int $limit = 50): Paginator;

    /**
     * @return Event[]
     */
    public function searchBySeries(string $name): array;

    /**
     * @return Event[]
     */
    public function searchBySeriesEntity(Series $series): array;

    /**
     * @return Event[]
     */
    public function searchBySeriesUuid(UuidInterface|string $uuid): array;

    /**
     * @return Event[]
     */
    public function searchBySpeaker(string $name): array;
}
