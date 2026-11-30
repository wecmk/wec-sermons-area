<?php

namespace App\Services\Attachment;

use App\Entity\AttachmentMetadata;
use Doctrine\ORM\EntityManagerInterface;

class AttachmentService
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function delete(int|string $id): bool
    {
        $attachment = $this->em->getRepository(AttachmentMetadata::class)->find($id);
        if ($attachment !== null) {
            $this->em->remove($attachment);
            $this->em->flush();
        }

        return true;
    }
}
