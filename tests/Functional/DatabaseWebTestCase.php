<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\AttachmentMetadata;
use App\Entity\AttachmentMetadataType;
use App\Entity\BibleBooks;
use App\Entity\Event;
use App\Entity\Series;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class DatabaseWebTestCase extends WebTestCase
{
    private static bool $schemaInitialized = false;

    protected KernelBrowser $client;
    protected EntityManagerInterface $em;
    protected string $testMediaDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->testMediaDir = static::getContainer()->getParameter('kernel.project_dir') . '/var/test-media';

        if (!is_dir($this->testMediaDir)) {
            mkdir($this->testMediaDir, 0777, true);
        }
        $this->clearTestMedia();

        $metadata = $this->em->getMetadataFactory()->getAllMetadata();
        if (!self::$schemaInitialized) {
            $schemaTool = new SchemaTool($this->em);
            $schemaTool->dropSchema($metadata);
            $schemaTool->createSchema($metadata);
            self::$schemaInitialized = true;
        } else {
            $connection = $this->em->getConnection();
            $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
            foreach ($metadata as $classMetadata) {
                $tableName = $classMetadata->getTableName();
                $connection->executeStatement(sprintf('DELETE FROM `%s`', $tableName));
                foreach ($classMetadata->associationMappings as $mapping) {
                    if (isset($mapping['joinTable']['name'])) {
                        $connection->executeStatement(sprintf('DELETE FROM `%s`', $mapping['joinTable']['name']));
                    }
                }
            }
            $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
            $this->em->clear();
        }
    }

    protected function tearDown(): void
    {
        $this->clearTestMedia();
        if (isset($this->em)) {
            $this->em->close();
            $this->em->getConnection()->close();
        }
        parent::tearDown();
    }

    protected function clearTestMedia(): void
    {
        if (!is_dir($this->testMediaDir)) {
            return;
        }
        foreach (glob($this->testMediaDir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    /**
     * @param list<string> $roles
     */
    protected function createUser(
        string $username = 'member',
        string $plainPassword = 'password123',
        array $roles = ['ROLE_USER'],
        string $email = 'member@example.com'
    ): User {
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User();
        $user->setUsername($username)
            ->setEmail($email)
            ->setRoles($roles);
        $user->setPassword($hasher->hashPassword($user, $plainPassword));

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    protected function createSeries(
        string $name,
        bool $complete = false,
        ?string $author = null,
        ?\DateTimeInterface $startDate = null,
        bool $isPublic = true
    ): Series {
        $series = new Series(null, $name);
        $series->setComplete($complete)
            ->setAuthor($author)
            ->setStartDate($startDate)
            ->setIsPublic($isPublic);

        $this->em->persist($series);
        $this->em->flush();

        return $series;
    }

    protected function createEvent(
        ?\DateTimeInterface $date = null,
        string $apm = 'AM',
        string $title = 'Sample Sermon',
        string $reading = 'John 3:16',
        string $speaker = 'Roger March',
        ?Series $series = null,
        bool $isPublic = true,
        bool $corrupt = false,
        ?string $youTubeLink = null,
        string $tags = ''
    ): Event {
        $event = new Event();
        $event->setDate($date ?? new \DateTime('2025-03-16'))
            ->setApm($apm)
            ->setTitle($title)
            ->setReading($reading)
            ->setSpeaker($speaker)
            ->setIsPublic($isPublic)
            ->setCorrupt($corrupt)
            ->setYouTubeLink($youTubeLink)
            ->setTags($tags);

        if ($series !== null) {
            $event->addSeries($series);
        }

        $this->em->persist($event);
        $this->em->flush();

        return $event;
    }

    protected function createAttachmentType(
        string $type = 'sermon-recording',
        string $name = 'Sermon',
        bool $canBePublic = true
    ): AttachmentMetadataType {
        $entity = new AttachmentMetadataType($type, $name, $name . ' description', $canBePublic);
        $entity->setCanBePublic($canBePublic);
        $this->em->persist($entity);
        $this->em->flush();

        return $entity;
    }

    protected function createAttachment(
        Event $event,
        AttachmentMetadataType $type,
        string $content = 'fake audio payload',
        bool $isPublic = true,
        bool $complete = true,
        string $mimeType = 'audio/mpeg',
        string $extension = '.mp3'
    ): AttachmentMetadata {
        $attachment = new AttachmentMetadata();
        $attachment->setEvent($event)
            ->setType($type)
            ->setMimeType($mimeType)
            ->setExtension($extension)
            ->setContentLength((string) strlen($content))
            ->setHash(hash('sha512', $content))
            ->setHashAlgo('sha512')
            ->setIsPublic($isPublic)
            ->setComplete($complete);

        $event->addAttachmentMetadata($attachment);

        $this->em->persist($attachment);
        $this->em->flush();

        file_put_contents($this->testMediaDir . DIRECTORY_SEPARATOR . $attachment->getUuid()->toString(), $content);

        return $attachment;
    }

    protected function createBibleBook(string $book, int $sort): BibleBooks
    {
        $entity = new BibleBooks();
        $entity->setBook($book)->setSort($sort);
        $this->em->persist($entity);
        $this->em->flush();

        return $entity;
    }
}
