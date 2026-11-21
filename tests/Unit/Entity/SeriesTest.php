<?php

declare(strict_types=1);

namespace App\Tests\Unit\Entity;

use App\Entity\Series;
use PHPUnit\Framework\TestCase;
use Ramsey\Uuid\Uuid;

final class SeriesTest extends TestCase
{
    public function testConstructorGeneratesUuidAndSetsDefaults(): void
    {
        $series = new Series(null, 'Genesis');

        self::assertTrue(Uuid::isValid($series->getUuid()->toString()));
        self::assertSame('Genesis', $series->getName());
        self::assertFalse($series->getComplete());
        self::assertTrue($series->getIsPublic());
        self::assertSame('', $series->getDescription());
    }

    public function testPrettyNameIncludesAuthorAndYearWhenComplete(): void
    {
        $series = new Series(null, 'Colossians');
        $series->setAuthor('Allan Huxtable')
            ->setStartDate(new \DateTime('2022-01-09'))
            ->setComplete(true);

        self::assertSame('Colossians - Allan Huxtable  (2022)', $series->getPrettyName());
        self::assertSame('Colossians - Allan Huxtable  (2022)', (string) $series);
    }

    public function testPrettyNameOmitsYearWhenIncomplete(): void
    {
        $series = new Series(null, 'Hebrews');
        $series->setAuthor('Roger March')
            ->setStartDate(new \DateTime('2025-05-01'))
            ->setComplete(false);

        self::assertSame('Hebrews - Roger March', $series->getPrettyName());
    }

    public function testSetDescriptionNullDefaultsToEmptyString(): void
    {
        $series = new Series();
        $series->setDescription(null);

        self::assertSame('', $series->getDescription());
    }
}
