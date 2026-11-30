<?php

namespace App\Services\Event;

use App\Entity\Event;
use App\Repository\EventRepository;
use Doctrine\ORM\EntityManagerInterface;

class PublicSermonsService
{
    private readonly EventRepository $repository;

    public function __construct(EntityManagerInterface $em)
    {
        $this->repository = $em->getRepository(Event::class);
    }

    /**
     * Returns all public sermons
     * @return Event[]
     */
    public function all(): array
    {
        return $this->repository->findBy(['isPublic' => true]);
    }
}
