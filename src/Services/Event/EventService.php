<?php

namespace App\Services\Event;

use App\Entity\Event;
use App\Repository\EventRepository;
use Doctrine\ORM\EntityManagerInterface;

/*
 * @author Samuel Pearce <samuelcpearce@gmail.com>
 */
class EventService
{
    private readonly EventRepository $repository;

    public function __construct(private readonly EntityManagerInterface $em)
    {
        $this->repository = $this->em->getRepository(Event::class);
    }

    /**
     * Returns an array of matching items
     * @param string $title
     * @return Event[]
     */
    public function findBy(string $title): array
    {
        if ($title === '') {
            $title = 'Uncategorised';
        }

        return $this->repository->findBy(['title' => $title]);
    }

    /**
     * Adds a sermon
     * @param Event $sermon
     * @return Event The managed persisted object
     */
    public function add(Event $sermon): Event
    {
        $this->em->persist($sermon);
        $this->em->flush();

        return $sermon;
    }

    public function getById(int $id): ?Event
    {
        return $this->repository->find($id);
    }

    public function deleteById(int $id): void
    {
        $event = $this->em->getReference(Event::class, $id);
        if ($event !== null) {
            $this->em->remove($event);
            $this->em->flush();
        }
    }
}
