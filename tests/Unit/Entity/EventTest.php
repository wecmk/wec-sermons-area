<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\AttachmentMetadata;
use App\Entity\Event;
use App\Entity\Series;
use PHPUnit\Framework\TestCase;

final class EventTest extends TestCase
{
    public function testDefaults(): void
    {
        $event = new Event();

        self::assertInstanceOf(\DateTimeInterface::class, $event->getDate());
        self::assertFalse($event->getCorrupt());
        self::assertFalse($event->getIsPublic());
        self::assertSame('', $event->getReading());
        self::assertSame('', $event->getSecondReading());
        self::assertSame('', $event->getTitle());
        self::assertSame('', $event->getSpeaker());
        self::assertCount(0, $event->getSeries());
        self::assertCount(0, $event->getAttachmentMetadata());
    }

    public function testNullCoalescingSetters(): void
    {
        $event = new Event();
        $event->setTitle(null)
            ->setReading(null)
            ->setSecondReading(null)
            ->setSpeaker(null)
            ->setTags(null)
            ->setPublicComments(null)
            ->setPrivateComments(null);

        self::assertSame('', $event->getTitle());
        self::assertSame('', $event->getReading());
        self::assertSame('', $event->getSecondReading());
        self::assertSame('', $event->getSpeaker());
        self::assertSame('', $event->getTags());
        self::assertSame('', $event->getPublicComments());
        self::assertSame('', $event->getPrivateComments());
    }

    public function testFilenameFormatting(): void
    {
        $event = new Event();
        $event->setDate(new \DateTime('2025-03-16'))
            ->setApm('AM')
            ->setReading('Romans 8:1-17')
            ->setTitle('No Condemnation')
            ->setSpeaker('Roger March')
            ->setLegacyId('1234');

        self::assertSame(
            '2025-03-16 - AM - Romans 8:1-17 - No Condemnation - Roger March.mp3',
            $event->filename('.mp3')
        );
        self::assertSame(
            '2025-03-16-AM-Romans 8:1-17-No Condemnation-Roger March-1234.mp3',
            $event->getFilename('.mp3')
        );
    }

    public function testFilenameSanitizesPathSeparatorsAndNormalizesExtension(): void
    {
        $event = new Event();
        $event->setDate(new \DateTime('2025-03-16'))
            ->setApm('PM')
            ->setReading('John 1:14/17')
            ->setTitle("Law / Gospel \\ Grace\r\n")
            ->setSpeaker('Roger March')
            ->setLegacyId('');

        self::assertSame(
            '2025-03-16-PM-John 1:14-17-Law - Gospel - Grace-Roger March.mp3',
            $event->getFilename('mp3')
        );
        self::assertSame(
            '2025-03-16 - PM - John 1:14-17 - Law - Gospel - Grace - Roger March.pdf',
            $event->filename('pdf')
        );
        self::assertSame(
            '2025-03-16-PM-John 1:14-17-Law - Gospel - Grace-Roger March',
            $event->getFilename(null)
        );
    }

    public function testSeriesAndAttachmentRelations(): void
    {
        $event = new Event();
        $series = new Series(null, 'Romans');
        $attachment = new AttachmentMetadata();

        $event->addSeries($series);
        $event->addSeries($series); // idempotent
        self::assertCount(1, $event->getSeries());

        $event->removeSeries($series);
        self::assertCount(0, $event->getSeries());

        $event->addAttachmentMetadata($attachment);
        self::assertCount(1, $event->getAttachmentMetadata());
        self::assertSame($event, $attachment->getEvent());

        $event->removeAttachmentMetadata($attachment);
        self::assertCount(0, $event->getAttachmentMetadata());
        self::assertNull($attachment->getEvent());
    }
}
