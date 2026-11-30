<?php

namespace App\Services\Filesystem;

use Symfony\Component\Filesystem\Exception\FileNotFoundException;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;

class WecFilesystem extends Filesystem
{
    public function __construct(private readonly string $filesystemBasePath)
    {
    }

    /**
     * @param string|\Stringable|iterable<mixed, string|\Stringable> $files
     */
    public function touch(string|\Stringable|iterable $files, ?int $time = null, ?int $atime = null): void
    {
        if (is_iterable($files)) {
            $mapped = [];
            foreach ($files as $file) {
                $mapped[] = $this->getFilePath($file);
            }
            parent::touch($mapped, $time, $atime);

            return;
        }

        parent::touch($this->getFilePath($files), $time, $atime);
    }

    /**
     * @param string|\Stringable|iterable<mixed, string|\Stringable> $files
     */
    public function remove(string|\Stringable|iterable $files): void
    {
        if (is_iterable($files)) {
            $mapped = [];
            foreach ($files as $file) {
                $mapped[] = $this->getFilePath($file);
            }
            parent::remove($mapped);

            return;
        }

        parent::remove($this->getFilePath($files));
    }

    /**
     * Writes content to a file.
     *
     * @param string|\Stringable $filename The file to write to
     * @param string             $content  Content to write to the file
     * @param int                $startsAt Start writing content at this location
     * @param int|null           $length   Only write content until this length is reached
     *
     * @return false|int the position of the file pointer referenced by handle as an integer
     */
    public function writeContentToFile(string|\Stringable $filename, string $content, int $startsAt = 0, ?int $length = null): int|false
    {
        $path = $this->getFilePath($filename);
        $outputStream = fopen($path, 'c+b');
        if ($outputStream === false) {
            throw new IOException(sprintf('Unable to open "%s" for writing.', $path), 0, null, $path);
        }

        try {
            fseek($outputStream, $startsAt);
            if ($length !== null) {
                fwrite($outputStream, $content, $length);
            } else {
                fwrite($outputStream, $content);
            }
            $pointer = ftell($outputStream);
        } finally {
            fclose($outputStream);
        }

        return $pointer;
    }

    /**
     * Calculates a hash of a file and compares it with the given hash.
     */
    public function hashIsValid(string|\Stringable $fileName, mixed $expectedHash, string $algo = 'sha512'): bool
    {
        if (!is_string($expectedHash) || $expectedHash === '') {
            return false;
        }

        $filename = $this->getFilePath($fileName);
        if (!is_file($filename)) {
            return false;
        }

        $actualHash = hash_file($algo, $filename);
        if ($actualHash === false) {
            return false;
        }

        return hash_equals(strtolower($expectedHash), strtolower($actualHash));
    }

    /**
     * @return int|false the size of the file in bytes, or false in case of an error
     *
     * @throws FileNotFoundException if the file is not found
     */
    public function size(string|\Stringable $fileName): int|false
    {
        $filename = $this->getFilePath($fileName);
        if (file_exists($filename)) {
            return filesize($filename);
        }

        throw new FileNotFoundException('File is not found', 0, null, $filename);
    }

    public function getFilePath(string|\Stringable $fileName): string
    {
        $name = (string) $fileName;
        if (
            $name === ''
            || $name === '.'
            || $name === '..'
            || str_contains($name, '/')
            || str_contains($name, '\\')
            || str_contains($name, "\0")
        ) {
            throw new \InvalidArgumentException('Invalid attachment filename.');
        }

        return $this->filesystemBasePath . $name;
    }
}
