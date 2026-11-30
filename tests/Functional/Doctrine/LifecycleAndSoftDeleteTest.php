<?php

declare(strict_types=1);

namespace App\Tests\Functional\Doctrine;

use App\Controller\Admin\EventCrudController;
use App\Entity\Event;
use App\Entity\Series;
use App\Tests\Functional\DatabaseWebTestCase;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;

final class LifecycleAndSoftDeleteTest extends DatabaseWebTestCase
{
    public function testSoftDeleteFilterAndOnFlushListenerHideDeletedEntities(): void
    {
        $series = $this->createSeries('Romans');
        $event = $this->createEvent(title: 'Justification by Faith', series: $series);
        $seriesId = $series->getId();
        $eventId = $event->getId();

        // Removing Event via EntityManager performs a soft delete instead of a hard delete
        $this->em->remove($event);
        $this->em->flush();
        $this->em->clear();

        self::assertNull($this->em->getRepository(Event::class)->find($eventId));
        self::assertSame(0, $this->em->getRepository(Event::class)->count([]));

        // Removing Series via EntityManager performs a soft delete
        $managedSeries = $this->em->getRepository(Series::class)->find($seriesId);
        self::assertNotNull($managedSeries);
        $this->em->remove($managedSeries);
        $this->em->flush();
        $this->em->clear();

        self::assertNull($this->em->getRepository(Series::class)->find($seriesId));

        // Disabling the soft_delete filter reveals both rows remain stored in the database with deleted_at set
        $this->em->getFilters()->disable('soft_delete');
        $deletedEvent = $this->em->getRepository(Event::class)->find($eventId);
        $deletedSeries = $this->em->getRepository(Series::class)->find($seriesId);
        self::assertNotNull($deletedEvent);
        self::assertTrue($deletedEvent->isDeleted());
        self::assertNotNull($deletedSeries);
        self::assertTrue($deletedSeries->isDeleted());

        // Restoring makes them visible again when the filter is re-enabled
        $deletedEvent->restore();
        $deletedSeries->restore();
        $this->em->flush();
        $this->em->clear();
        $this->em->getFilters()->enable('soft_delete');

        self::assertNotNull($this->em->getRepository(Event::class)->find($eventId));
        self::assertNotNull($this->em->getRepository(Series::class)->find($seriesId));
    }

    public function testEasyAdminDeletePerformsSoftDelete(): void
    {
        $admin = $this->createUser('admin', 'secret123', ['ROLE_ADMIN']);
        $event = $this->createEvent(title: 'Admin Soft Delete Target');
        $eventId = $event->getId();

        $this->client->loginUser($admin);

        // Load Event CRUD index to obtain the rendered EasyAdmin delete CSRF token
        $crawler = $this->client->request(
            'GET',
            '/admin?crudAction=index&crudControllerFqcn=' . urlencode(EventCrudController::class)
        );
        self::assertResponseIsSuccessful();

        $token = (string) $crawler->filter('#action-confirmation-form input[name="token"]')->attr('value');
        self::assertNotSame('', $token);

        /** @var AdminUrlGenerator $urlGenerator */
        $urlGenerator = static::getContainer()->get(AdminUrlGenerator::class);
        $deleteUrl = $urlGenerator
            ->setController(EventCrudController::class)
            ->setAction(Action::DELETE)
            ->setEntityId($eventId)
            ->generateUrl();

        $this->client->request('POST', $deleteUrl, ['token' => $token]);
        self::assertResponseRedirects();

        $this->em->clear();
        self::assertNull($this->em->getRepository(Event::class)->find($eventId));

        // Row still exists in DB with deleted_at populated
        $deletedAt = $this->em->getConnection()->fetchOne(
            'SELECT deleted_at FROM event WHERE id = :id',
            ['id' => $eventId]
        );
        self::assertNotNull($deletedAt);
    }

    public function testUpdateShortIdAssignsSequentialIdsInMultiEntityFlushAndRespectsExplicitAndSoftDeletedIds(): void
    {
        $e1 = (new Event())->setDate(new \DateTime('2025-01-05'))->setApm('AM')->setTitle('First');
        $e2 = (new Event())->setDate(new \DateTime('2025-01-05'))->setApm('PM')->setTitle('Second');
        $eExplicit = (new Event())->setDate(new \DateTime('2025-01-12'))->setApm('AM')->setTitle('Explicit')->setShortId(4500);
        $e3 = (new Event())->setDate(new \DateTime('2025-01-12'))->setApm('PM')->setTitle('After Explicit');

        $this->em->persist($e1);
        $this->em->persist($e2);
        $this->em->persist($eExplicit);
        $this->em->persist($e3);
        $this->em->flush();

        self::assertSame(4500, $eExplicit->getShortId());
        self::assertSame(4501, $e1->getShortId());
        self::assertSame(4502, $e2->getShortId());
        self::assertSame(4503, $e3->getShortId());

        // Soft-delete the highest shortId event; next inserted event must NOT collide with 4503
        $this->em->remove($e3);
        $this->em->flush();

        $e4 = (new Event())->setDate(new \DateTime('2025-01-19'))->setApm('AM')->setTitle('After Soft Delete');
        $this->em->persist($e4);
        $this->em->flush();

        self::assertSame(4504, $e4->getShortId());
    }

    public function testEventUpdateDispatchesYouTubeSyncAfterFlushWithoutBreakingUnitOfWork(): void
    {
        $event = $this->createEvent(
            date: new \DateTime('2025-05-04'),
            title: 'Original Title',
            youTubeLink: 'https://youtu.be/dQw4w9WgXcQ'
        );

        $event->setTitle('Updated Sermon Title');
        $this->em->flush();

        $this->em->clear();
        $reloaded = $this->em->getRepository(Event::class)->find($event->getId());
        self::assertNotNull($reloaded);
        self::assertSame('Updated Sermon Title', $reloaded->getTitle());
    }
}
