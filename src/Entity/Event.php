<?php

declare(strict_types=1);

namespace App\Entity;

use ApiPlatform\Core\Annotation\ApiFilter;
use ApiPlatform\Core\Annotation\ApiProperty;
use ApiPlatform\Core\Annotation\ApiResource;
use App\Repository\EventRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Traits\SoftDeletableTrait;
use App\Entity\Traits\TimestampableTrait;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\DateFilter;
use App\Doctrine\ShortIdGenerator;

/**
 * @ApiResource(attributes={"order"={"date": "DESC", "apm": "DESC"}})
 * @ApiFilter(DateFilter::class, properties={"updatedAt"})
 */
#[ORM\Entity(repositoryClass: EventRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Event implements CanBeDownloaded, SoftDeletableInterface
{
    /**
     * Hook SoftDeleteable behavior
     * updates deletedAt field
     */
    use SoftDeletableTrait;
    use TimestampableTrait;

    /**
     * @ApiProperty(identifier=false, readable=false)
     */
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::INTEGER, nullable: false)]
    private int $id;

    /**
     * @ApiProperty(identifier=true)
     */
    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::INTEGER, unique: true, nullable: false)]
    private ?int $shortId = null;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $date;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, length: 3)]
    private ?string $apm = null;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, length: 255)]
    private ?string $reading = '';

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, length: 255)]
    private ?string $secondReading = '';

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, length: 255)]
    private ?string $title = '';

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::BOOLEAN)]
    private ?bool $corrupt = false;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::BOOLEAN)]
    private ?bool $isPublic = false;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::TEXT)]
    private ?string $tags = "";

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::TEXT)]
    private ?string $publicComments = "";

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::TEXT)]
    private ?string $privateComments = "";

    /**
     * @var \Doctrine\Common\Collections\Collection<int, \App\Entity\AttachmentMetadata>
     */
    #[ORM\OneToMany(targetEntity: AttachmentMetadata::class, mappedBy: 'event', orphanRemoval: true, cascade: ['persist'])]
    private Collection $attachmentMetadata;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, length: 10, nullable: true)]
    private ?string $legacyId = '';

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, length: 255, nullable: true)]
    private ?string $youTubeLink = null;

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::STRING, length: 255, nullable: false)]
    private ?string $speaker = "";

    /**
     * @var \Doctrine\Common\Collections\Collection<int, \App\Entity\Series>
     */
    #[ORM\ManyToMany(targetEntity: Series::class, inversedBy: 'events')]
    private Collection $series;

    public function __construct()
    {
        $this->date = new \DateTime('NOW');
        $this->setCreatedAt(new \DateTime());
        $this->setUpdatedAt(new \DateTime());
        $this->attachmentMetadata = new ArrayCollection();
        $this->series = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): Event
    {
        $this->id = $id;

        return $this;
    }

    public function getShortId(): ?int
    {
        return $this->shortId;
    }

    public function setShortId(int $shortId): Event
    {
        $this->shortId = $shortId;

        return $this;
    }
    public function getDate(): ?\DateTimeInterface
    {
        return $this->date;
    }

    public function setDate(\DateTimeInterface $date): self
    {
        $this->date = $date;

        return $this;
    }

    public function getApm(): ?string
    {
        return $this->apm;
    }

    public function setApm($apm): self
    {
        $this->apm = $apm;

        return $this;
    }

    public function getReading(): ?string
    {
        return $this->reading;
    }

    public function setReading(?string $reading): self
    {
        $this->reading = $reading ?: "";

        return $this;
    }

    public function getSecondReading(): ?string
    {
        return $this->secondReading;
    }

    public function setSecondReading(?string $secondReading): self
    {
        $this->secondReading = $secondReading ?: "";

        return $this;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setTitle(?string $title): self
    {
        $this->title = $title ?: "";

        return $this;
    }

    public function getCorrupt(): ?bool
    {
        return $this->corrupt;
    }

    public function setCorrupt(bool $corrupt): self
    {
        $this->corrupt = $corrupt;

        return $this;
    }

    public function getIsPublic(): ?bool
    {
        return $this->isPublic;
    }

    public function setIsPublic(bool $isPublic): self
    {
        $this->isPublic = $isPublic;

        return $this;
    }

    public function getTags(): ?string
    {
        return $this->tags;
    }

    public function setTags(?string $tags): self
    {
        $this->tags = $tags ?: "";

        return $this;
    }

    public function getPublicComments(): ?string
    {
        return $this->publicComments;
    }

    public function setPublicComments(?string $publicComments): self
    {
        $this->publicComments = $publicComments ?: "";

        return $this;
    }

    public function getPrivateComments(): ?string
    {
        return $this->privateComments;
    }

    public function setPrivateComments(?string $privateComments): self
    {
        $this->privateComments = $privateComments ?: "";

        return $this;
    }

    /**
     * @return Collection|AttachmentMetadata[]
     */
    public function getAttachmentMetadata(): Collection
    {
        return $this->attachmentMetadata;
    }

    public function addAttachmentMetadata(AttachmentMetadata $attachmentMetadata): self
    {
        if (!$this->attachmentMetadata->contains($attachmentMetadata)) {
            $this->attachmentMetadata[] = $attachmentMetadata;
            $attachmentMetadata->setEvent($this);
        }

        return $this;
    }

    public function removeAttachmentMetadata(AttachmentMetadata $attachmentMetadata): self
    {
        if ($this->attachmentMetadata->contains($attachmentMetadata)) {
            $this->attachmentMetadata->removeElement($attachmentMetadata);
            // set the owning side to null (unless already changed)
            if ($attachmentMetadata->getEvent() === $this) {
                $attachmentMetadata->setEvent(null);
            }
        }

        return $this;
    }

    public function getLegacyId(): ?string
    {
        return $this->legacyId;
    }

    public function setLegacyId(?string $legacyId): self
    {
        $this->legacyId = $legacyId;

        return $this;
    }

    public function filename(?string $extension): string
    {
        return $this->getDate()->format('Y-m-d')
            . $this->formatFileNamePart($this->getApm())
            . $this->formatFileNamePart($this->getReading())
            . $this->formatFileNamePart($this->getTitle())
            . $this->formatFileNamePart($this->getSpeaker())
            . $this->normalizeExtension($extension);
    }

    private function formatFileNamePart(?string $stringPart): string
    {
        $sanitized = $this->sanitizeFilenamePart($stringPart);

        return $sanitized === '' ? '' : ' - ' . $sanitized;
    }

    private function sanitizeFilenamePart(?string $part): string
    {
        if ($part === null || $part === '') {
            return '';
        }

        $sanitized = preg_replace('/[\x00-\x1F\x7F]+/', '', $part) ?? '';
        $sanitized = str_replace(['/', '\\'], '-', $sanitized);

        return trim($sanitized);
    }

    private function normalizeExtension(?string $extension): string
    {
        $clean = $this->sanitizeFilenamePart($extension);
        if ($clean === '' || $clean === '.') {
            return '';
        }

        return str_starts_with($clean, '.') ? $clean : '.' . $clean;
    }

    public function getSpeaker(): ?string
    {
        return $this->speaker;
    }

    public function setSpeaker(?string $Speaker): self
    {
        $this->speaker = $Speaker ?: "";

        return $this;
    }

    /**
     * @return Collection|Series[]
     */
    public function getSeries(): Collection
    {
        return $this->series;
    }

    public function addSeries(Series $series): self
    {
        if (!$this->series->contains($series)) {
            $this->series[] = $series;
        }

        return $this;
    }

    public function removeSeries(Series $series): self
    {
        $this->series->removeElement($series);

        return $this;
    }

    public function getYouTubeLink(): ?string
    {
        return $this->youTubeLink;
    }

    public function setYouTubeLink(?string $youTubeLink): self
    {
        $this->youTubeLink = $youTubeLink;

        return $this;
    }

    public function getFilename(?string $extension): string
    {
        $parts = array_filter([
            $this->getDate()->format('Y-m-d'),
            $this->sanitizeFilenamePart($this->getApm()),
            $this->sanitizeFilenamePart($this->getReading()),
            $this->sanitizeFilenamePart($this->getTitle()),
            $this->sanitizeFilenamePart($this->getSpeaker()),
            $this->sanitizeFilenamePart($this->getLegacyId()),
        ], static fn (string $part): bool => $part !== '');

        return implode('-', $parts) . $this->normalizeExtension($extension);
    }
}
