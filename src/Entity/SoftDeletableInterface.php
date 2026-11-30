<?php

declare(strict_types=1);

namespace App\Entity;

interface SoftDeletableInterface
{
    public function getDeletedAt(): ?\DateTimeInterface;

    public function setDeletedAt(?\DateTimeInterface $deletedAt): static;

    public function delete(): void;

    public function restore(): void;

    public function isDeleted(): bool;
}
