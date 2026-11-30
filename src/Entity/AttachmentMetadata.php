<?php

namespace App\Entity;

use App\Entity\Traits\TimestampableTrait;
use App\Repository\AttachmentMetadataRepository;
use Doctrine\ORM\Mapping as ORM;
use Ramsey\Uuid\Uuid;
use Ramsey\Uuid\UuidInterface;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Serializer\Attribute\SerializedName;

#[ORM\Entity(repositoryClass: AttachmentMetadataRepository::class)]
#[ORM\HasLifecycleCallbacks]
class AttachmentMetadata
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::INTEGER)]
    private int $id;

    #[ORM\Column(type: 'uuid', unique: true)]
    #[SerializedName('id')]
    #[Groups(['user:write'])]
    private UuidInterface $uuid;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, length: 255)]
    private string $mimeType = '';

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, length: 10)]
    private string $extension = '';

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, length: 255)]
    private string $contentLength = '';

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::BOOLEAN)]
    private bool $complete = false;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, length: 128)]
    private string $hash = "";

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, length: 10)]
    private string $hashAlgo = "sha512";

    #[ORM\ManyToOne(targetEntity: \App\Entity\Event::class, inversedBy: 'attachmentMetadata')]
    private ?Event $event = null;

    #[ORM\ManyToOne(targetEntity: \App\Entity\AttachmentMetadataType::class, cascade: ['persist'])]
    private ?AttachmentMetadataType $type = null;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::BOOLEAN)]
    private bool $isPublic = false;

    public function __construct(?UuidInterface $uuid = null)
    {
        $this->uuid = $uuid ?: Uuid::uuid4();
        $this->setCreatedAt(new \DateTime());
        $this->setUpdatedAt(new \DateTime());
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): AttachmentMetadata
    {
        $this->id = $id;

        return $this;
    }

    public function getUuid(): UuidInterface
    {
        return $this->uuid;
    }
    public function getMimeType(): ?string
    {
        return $this->mimeType;
    }

    public function setMimeType(string $mimeType): self
    {
        $this->mimeType = $mimeType;

        return $this;
    }

    public function getExtension(): ?string
    {
        return $this->extension;
    }

    public function setExtension(string $extension): self
    {
        $this->extension = $extension;

        return $this;
    }

    public function getContentLength(): ?string
    {
        return $this->contentLength;
    }

    public function setContentLength(string $contentLength): self
    {
        $this->contentLength = $contentLength;

        return $this;
    }

    public function getHash(): string
    {
        return $this->hash;
    }

    public function getComplete(): ?bool
    {
        return $this->complete;
    }

    public function setComplete(bool $complete): self
    {
        $this->complete = $complete;

        return $this;
    }

    public function setHash(string $hash): self
    {
        $this->hash = $hash;

        return $this;
    }

    public function getEvent(): ?Event
    {
        return $this->event;
    }

    public function setEvent(?Event $event): self
    {
        $this->event = $event;

        return $this;
    }

    public function getType(): ?AttachmentMetadataType
    {
        return $this->type;
    }

    public function setType(?AttachmentMetadataType $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function getIsPublic(): bool
    {
        return $this->type?->getCanBePublic() === true && $this->isPublic;
    }

    public function isDownloadable(): bool
    {
        try {
            return $this->event instanceof CanBeDownloaded
                && !$this->event->isDeleted()
                && $this->getIsPublic()
                && $this->complete === true;
        } catch (\Doctrine\ORM\EntityNotFoundException) {
            return false;
        }
    }

    public function setIsPublic(bool $isPublic): self
    {
        $this->isPublic = $isPublic;

        return $this;
    }

    public function getHashAlgo(): ?string
    {
        return $this->hashAlgo;
    }

    public function setHashAlgo(string $hashAlgo): self
    {
        $this->hashAlgo = $hashAlgo;

        return $this;
    }
}
