<?php

declare(strict_types=1);

namespace App\Tests\Unit\Services;

use App\Services\Filesystem\WecFilesystem;
use PHPUnit\Framework\TestCase;

final class WecFilesystemTest extends TestCase
{
    private string $tempDir;
    private WecFilesystem $filesystem;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'wec-fs-test-' . bin2hex(random_bytes(6)) . DIRECTORY_SEPARATOR;
        mkdir($this->tempDir, 0777, true);
        $this->filesystem = new WecFilesystem($this->tempDir);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            foreach (glob($this->tempDir . '*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($this->tempDir);
        }
    }

    public function testTouchWriteChunkedHashAndRemove(): void
    {
        $fileId = 'test-upload-uuid';
        $this->filesystem->touch($fileId);

        $chunk1 = 'Hello, ';
        $chunk2 = 'WEC Members!';
        $fullContent = $chunk1 . $chunk2;

        $pointer1 = $this->filesystem->writeContentToFile($fileId, $chunk1, 0, strlen($chunk1));
        self::assertSame(strlen($chunk1), $pointer1);

        $pointer2 = $this->filesystem->writeContentToFile($fileId, $chunk2, strlen($chunk1), strlen($chunk2));
        self::assertSame(strlen($fullContent), $pointer2);

        self::assertSame(strlen($fullContent), $this->filesystem->size($fileId));
        self::assertTrue($this->filesystem->hashIsValid($fileId, hash('sha512', $fullContent), 'sha512'));
        self::assertFalse($this->filesystem->hashIsValid($fileId, 'invalid-hash', 'sha512'));

        $this->filesystem->remove($fileId);
        self::assertFileDoesNotExist($this->filesystem->getFilePath($fileId));
    }

    public function testGetFilePathRejectsPathTraversal(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->filesystem->getFilePath('../etc/passwd');
    }

    public function testHashIsValidReturnsFalseForEmptyOrMissingFile(): void
    {
        self::assertFalse($this->filesystem->hashIsValid('missing-file', 'abc', 'sha512'));

        $fileId = 'hash-test-uuid';
        $this->filesystem->touch($fileId);
        self::assertFalse($this->filesystem->hashIsValid($fileId, '', 'sha512'));
    }
}
