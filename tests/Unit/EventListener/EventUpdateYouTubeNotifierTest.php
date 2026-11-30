<?php

declare(strict_types=1);

namespace App\Tests\Unit\EventListener;

use App\Entity\Event;
use App\EventListener\EventUpdateYouTubeNotifier;
use App\Message\UpdateYouTubeVideoMessage;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;

final class EventUpdateYouTubeNotifierTest extends TestCase
{
    public function testPostUpdateQueuesEventAndDispatchesMessageOnlyOnPostFlush(): void
    {
        /** @var \ArrayObject<int, object> $dispatched */
        $dispatched = new \ArrayObject();
        $bus = $this->createMock(MessageBusInterface::class);
        $bus->method('dispatch')->willReturnCallback(static function (object $message) use ($dispatched): Envelope {
            $dispatched->append($message);

            return new Envelope($message);
        });

        $em = $this->createStub(EntityManagerInterface::class);
        $notifier = new EventUpdateYouTubeNotifier($bus);

        $event = (new Event())
            ->setId(42)
            ->setDate(new \DateTime('2025-06-01'))
            ->setYouTubeLink('https://youtu.be/abc123');

        // Nothing dispatched inside postUpdate
        $notifier->postUpdate($event, new PostUpdateEventArgs($event, $em));
        self::assertCount(0, $dispatched);

        // Dispatched once in postFlush
        $notifier->postFlush(new PostFlushEventArgs($em));
        self::assertCount(1, $dispatched);
        $firstMessage = $dispatched[0];
        self::assertInstanceOf(UpdateYouTubeVideoMessage::class, $firstMessage);
        self::assertSame(42, $firstMessage->eventId);

        // Subsequent postFlush (e.g. triggered by OAuth token refresh flush) does not re-dispatch
        $notifier->postFlush(new PostFlushEventArgs($em));
        self::assertCount(1, $dispatched);
    }

    public function testSkipsDeletedPreCutoffOrLinklessEvents(): void
    {
        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(self::never())->method('dispatch');

        $em = $this->createStub(EntityManagerInterface::class);
        $notifier = new EventUpdateYouTubeNotifier($bus);

        $deleted = (new Event())->setId(1)->setDate(new \DateTime('2025-06-01'))->setYouTubeLink('https://youtu.be/a');
        $deleted->delete();

        $old = (new Event())->setId(2)->setDate(new \DateTime('2021-01-01'))->setYouTubeLink('https://youtu.be/b');
        $noLink = (new Event())->setId(3)->setDate(new \DateTime('2025-06-01'))->setYouTubeLink(null);

        $notifier->postUpdate($deleted, new PostUpdateEventArgs($deleted, $em));
        $notifier->postUpdate($old, new PostUpdateEventArgs($old, $em));
        $notifier->postUpdate($noLink, new PostUpdateEventArgs($noLink, $em));
        $notifier->postFlush(new PostFlushEventArgs($em));
    }
}
