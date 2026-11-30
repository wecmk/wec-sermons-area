<?php

namespace App\Entity;

class YouTubeLiveServices
{
    private ?int $id = null;

    private ?string $nextWeekAm = null;

    private ?string $nextWeekPm = null;

    private ?string $lastWeekAm = null;

    private ?string $lastWeekPm = null;

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNextWeekAm(): ?string
    {
        return $this->nextWeekAm;
    }

    public function setNextWeekAm(string $nextWeekAm): self
    {
        $this->nextWeekAm = $nextWeekAm;

        return $this;
    }

    public function getNextWeekPm(): ?string
    {
        return $this->nextWeekPm;
    }

    public function setNextWeekPm(string $nextWeekPm): self
    {
        $this->nextWeekPm = $nextWeekPm;

        return $this;
    }

    public function getLastWeekAm(): ?string
    {
        return $this->lastWeekAm;
    }

    public function setLastWeekAm(string $lastWeekAm): self
    {
        $this->lastWeekAm = $lastWeekAm;

        return $this;
    }

    public function getLastWeekPm(): ?string
    {
        return $this->lastWeekPm;
    }

    public function setLastWeekPm(string $lastWeekPm): self
    {
        $this->lastWeekPm = $lastWeekPm;

        return $this;
    }
}
