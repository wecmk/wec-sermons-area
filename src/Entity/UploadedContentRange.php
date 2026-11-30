<?php

/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

namespace App\Entity;

/**
 * Description of UploadedContentRange
 *
 * @author samuel
 */
class UploadedContentRange
{
    private readonly int $startsAt;
    private readonly int $endsAt;
    private readonly int $totalSize;

    public function __construct(string $rangeHeader)
    {
        if (preg_match('/^bytes (\d+)-(\d+)\/(\d+)$/', trim($rangeHeader), $matches) !== 1) {
            throw new \InvalidArgumentException(sprintf('Invalid Content-Range header "%s".', $rangeHeader));
        }

        $startsAt = (int) $matches[1];
        $endsAt = (int) $matches[2];
        $totalSize = (int) $matches[3];

        if ($totalSize <= 0 || $startsAt > $endsAt || $endsAt >= $totalSize) {
            throw new \InvalidArgumentException(sprintf('Out-of-bounds Content-Range header "%s".', $rangeHeader));
        }

        $this->startsAt = $startsAt;
        $this->endsAt = $endsAt;
        $this->totalSize = $totalSize;
    }

    public function startsAt(): int
    {
        return $this->startsAt;
    }

    public function endsAt(): int
    {
        return $this->endsAt;
    }

    public function totalSize(): int
    {
        return $this->totalSize;
    }

    public function length(): int
    {
        return ($this->endsAt + 1) - $this->startsAt;
    }
}
