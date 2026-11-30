<?php

declare(strict_types=1);

namespace App\Tests\App\Entity;

use App\Entity\UploadedContentRange;
use PHPUnit\Framework\TestCase;

final class UploadedContentRangeTest extends TestCase
{
    public function testStartsAtWithZero(): void
    {
        $range = new UploadedContentRange('bytes 0-524287/2000000');
        $this->assertEquals(0, $range->startsAt());
        $this->assertEquals(524287, $range->endsAt());
        $this->assertEquals(2000000, $range->totalSize());
        $this->assertEquals(524288, $range->length());
    }

    public function testStartsAtWith100(): void
    {
        $range = new UploadedContentRange('bytes 100-637285/4000000');
        $this->assertEquals(100, $range->startsAt());
        $this->assertEquals(637285, $range->endsAt());
        $this->assertEquals(4000000, $range->totalSize());
        $this->assertEquals(637186, $range->length());
    }

    public function testStartsAtWith400Offset(): void
    {
        $range = new UploadedContentRange('bytes 0-198/200');
        $this->assertEquals(0, $range->startsAt());
        $this->assertEquals(198, $range->endsAt());
        $this->assertEquals(200, $range->totalSize());
        $this->assertEquals(199, $range->length());
    }

    public function testInvalidHeaderThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new UploadedContentRange('invalid-header');
    }

    public function testOutOfBoundsRangeThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new UploadedContentRange('bytes 10-20/15');
    }
}
