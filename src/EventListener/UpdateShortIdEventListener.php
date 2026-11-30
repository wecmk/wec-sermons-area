<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\Event;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Contracts\Service\ResetInterface;

#[AsDoctrineListener(event: Events::onFlush, priority: 500)]
#[AsDoctrineListener(event: Events::postFlush)]
class UpdateShortIdEventListener implements ResetInterface
{
    private const string LOCK_NAME = 'wec_event_short_id';
    private const int MIN_SHORT_ID = 4000;

    private ?Connection $lockedConnection = null;

    public function __destruct()
    {
        $this->releaseLock();
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $em = $args->getObjectManager();
        $uow = $em->getUnitOfWork();

        /** @var list<Event> $eventsNeedingShortId */
        $eventsNeedingShortId = [];
        $maxExplicitShortId = 0;

        foreach ($uow->getScheduledEntityInsertions() as $entity) {
            if (!$entity instanceof Event) {
                continue;
            }

            $shortId = $entity->getShortId();
            if ($shortId === null || $shortId <= 0) {
                $eventsNeedingShortId[] = $entity;
            } elseif ($shortId > $maxExplicitShortId) {
                $maxExplicitShortId = $shortId;
            }
        }

        if ($eventsNeedingShortId === []) {
            return;
        }

        $connection = $em->getConnection();
        $isMySql = $connection->getDatabasePlatform() instanceof AbstractMySQLPlatform;

        if ($isMySql) {
            $acquired = (int) $connection->fetchOne(
                'SELECT GET_LOCK(:lockName, :timeout)',
                ['lockName' => self::LOCK_NAME, 'timeout' => 10]
            );
            if ($acquired !== 1) {
                throw new \RuntimeException('Unable to acquire lock for generating Event shortId.');
            }
            $this->lockedConnection = $connection;
        }

        $classMetadata = $em->getClassMetadata(Event::class);
        $quotedTable = $connection->quoteIdentifier($classMetadata->getTableName());
        $quotedColumn = $connection->quoteIdentifier($classMetadata->getColumnName('shortId'));

        $sql = sprintf('SELECT MAX(%s) FROM %s', $quotedColumn, $quotedTable);
        if ($isMySql) {
            $sql .= ' FOR UPDATE';
        }

        $dbMax = (int) $connection->fetchOne($sql);
        $highestExisting = max($dbMax, $maxExplicitShortId);
        $nextShortId = $highestExisting < self::MIN_SHORT_ID ? self::MIN_SHORT_ID : $highestExisting + 1;

        foreach ($eventsNeedingShortId as $event) {
            $event->setShortId($nextShortId++);
            $uow->recomputeSingleEntityChangeSet($classMetadata, $event);
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        $this->releaseLock();
    }

    public function reset(): void
    {
        $this->releaseLock();
    }

    private function releaseLock(): void
    {
        if ($this->lockedConnection === null) {
            return;
        }

        $connection = $this->lockedConnection;
        $this->lockedConnection = null;

        if (!$connection->isConnected()) {
            return;
        }

        try {
            $connection->fetchOne('SELECT RELEASE_LOCK(:lockName)', ['lockName' => self::LOCK_NAME]);
        } catch (\Throwable) {
            // Connection may already be closing or torn down.
        }
    }
}
