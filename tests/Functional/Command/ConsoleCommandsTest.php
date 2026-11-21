<?php

declare(strict_types=1);

namespace App\Tests\Functional\Command;

use App\Entity\BibleBooks;
use App\Entity\Series;
use App\Tests\Functional\DatabaseWebTestCase;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class ConsoleCommandsTest extends DatabaseWebTestCase
{
    public function testDatestampSeriesCommandSetsStartEndDatesAndAuthor(): void
    {
        $series = $this->createSeries('Ephesians', complete: true);
        $this->createEvent(
            date: new \DateTime('2022-01-09'),
            apm: 'AM',
            speaker: 'Roger March',
            series: $series
        );
        $this->createEvent(
            date: new \DateTime('2022-03-20'),
            apm: 'PM',
            speaker: 'Roger March',
            series: $series
        );

        $application = new Application(self::$kernel);
        $command = $application->find('app:datestampseries');
        $tester = new CommandTester($command);
        $tester->execute([]);

        $tester->assertCommandIsSuccessful();

        $this->em->clear();
        $reloaded = $this->em->getRepository(Series::class)->find($series->getId());
        self::assertNotNull($reloaded);
        self::assertSame('2022-01-09', $reloaded->getStartDate()?->format('Y-m-d'));
        self::assertSame('2022-03-20', $reloaded->getEndDate()?->format('Y-m-d'));
        self::assertSame('Roger March', $reloaded->getAuthor());
    }

    public function testInitCommandSeedsBibleBooks(): void
    {
        $application = new Application(self::$kernel);
        $command = $application->find('app:init');
        $tester = new CommandTester($command);

        $tester->execute([]);
        $tester->assertCommandIsSuccessful();

        $count = $this->em->getRepository(BibleBooks::class)->count([]);
        self::assertSame(66, $count);

        // BibleBooksFixtures itself is idempotent when re-run
        $bibleBooksFixtures = new \App\DataFixtures\BibleBooksFixtures();
        $bibleBooksFixtures->load($this->em);

        self::assertSame(66, $this->em->getRepository(BibleBooks::class)->count([]));
    }
}
