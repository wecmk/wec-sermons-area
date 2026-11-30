<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\AttachmentMetadata;
use App\Services\Filesystem\WecFilesystem;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Event\PreRemoveEventArgs;
use Doctrine\ORM\Events;
use Psr\Log\LoggerInterface;

/**
 * Deletes the underlying media file from disk when an AttachmentMetadata entity is removed.
 */
#[AsEntityListener(event: Events::preRemove, method: 'preRemove', entity: AttachmentMetadata::class)]
class AttachmentMetadataDeletedNotifier
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly WecFilesystem $filesystem,
    ) {
    }

    public function preRemove(AttachmentMetadata $attachmentMetadata, PreRemoveEventArgs $args): void
    {
        $uuid = $attachmentMetadata->getUuid()->toString();
        $this->logger->alert('Deleting ' . $uuid);
        $this->filesystem->remove($uuid);
    }
}
