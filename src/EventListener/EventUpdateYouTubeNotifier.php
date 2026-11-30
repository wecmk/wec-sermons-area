<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Event;
use App\Message\UpdateYouTubeVideoMessage;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Events;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Queues updated Events during Doctrine flush and dispatches YouTube metadata updates after flush completes.
 */
#[AsEntityListener(event: Events::postUpdate, method: 'postUpdate', entity: Event::class)]
#[AsDoctrineListener(event: Events::postFlush)]
class EventUpdateYouTubeNotifier implements ResetInterface
{
    /**
     * @var array<int, int>
     */
    private array $pendingEventIds = [];

    public function __construct(
        private readonly MessageBusInterface $messageBus,
    ) {
    }

    public function postUpdate(Event $event, PostUpdateEventArgs $args): void
    {
        $eventId = $event->getId();
        if ($eventId === null || $event->isDeleted()) {
            return;
        }

        $youTubeLink = $event->getYouTubeLink();
        if ($youTubeLink === null || trim($youTubeLink) === '') {
            return;
        }

        if ($event->getDate()->getTimestamp() > (int) strtotime('10 April 2021')) {
            $this->pendingEventIds[$eventId] = $eventId;
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        if ($this->pendingEventIds === []) {
            return;
        }

        $eventIds = array_values($this->pendingEventIds);
        $this->pendingEventIds = [];

        foreach ($eventIds as $eventId) {
            $this->messageBus->dispatch(new UpdateYouTubeVideoMessage($eventId));
        }
    }

    public function reset(): void
    {
        $this->pendingEventIds = [];
    }
}
