<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Entity\SoftDeletableInterface;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;

#[AsDoctrineListener(event: Events::onFlush)]
class SoftDeleteListener
{
    public function onFlush(OnFlushEventArgs $args): void
    {
        $em = $args->getObjectManager();
        $uow = $em->getUnitOfWork();

        foreach ($uow->getScheduledEntityDeletions() as $entity) {
            if (!$entity instanceof SoftDeletableInterface) {
                continue;
            }

            $oldValue = $entity->getDeletedAt();
            if ($oldValue !== null) {
                continue;
            }

            $entity->delete();
            $newValue = $entity->getDeletedAt();

            $em->persist($entity);
            $uow->propertyChanged($entity, 'deletedAt', $oldValue, $newValue);
            $uow->scheduleExtraUpdate($entity, [
                'deletedAt' => [$oldValue, $newValue],
            ]);
        }
    }
}
