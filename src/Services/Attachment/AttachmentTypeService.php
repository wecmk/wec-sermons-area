<?php

namespace App\Services\Attachment;

use App\Entity\AttachmentMetadataType;
use App\Repository\AttachmentMetadataTypeRepository;
use Doctrine\ORM\EntityManagerInterface;

class AttachmentTypeService
{
    private readonly AttachmentMetadataTypeRepository $repository;

    public function __construct(private readonly EntityManagerInterface $em)
    {
        $this->repository = $this->em->getRepository(AttachmentMetadataType::class);
    }

    public function create(string $name, string $type, string $description, bool $canBePublic = true): AttachmentMetadataType
    {
        $attachment = new AttachmentMetadataType($type, $name, $description, $canBePublic);

        $this->em->persist($attachment);
        $this->em->flush();

        return $attachment;
    }

    public function findByType(string $type): ?AttachmentMetadataType
    {
        return $this->repository->findOneBy([
            'type' => $type,
        ]);
    }
}
