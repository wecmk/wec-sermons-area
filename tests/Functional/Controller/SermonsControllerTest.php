<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Tests\Functional\DatabaseWebTestCase;

final class SermonsControllerTest extends DatabaseWebTestCase
{
    public function testSermonsIndexListsEventsAndPaginates(): void
    {
        $user = $this->createUser('member1');
        $series = $this->createSeries('Romans');

        for ($i = 1; $i <= 18; ++$i) {
            $this->createEvent(
                date: new \DateTime(sprintf('2025-01-%02d', $i)),
                apm: 'AM',
                title: sprintf('Sermon Number %02d', $i),
                reading: sprintf('Romans 1:%d', $i),
                speaker: 'Roger March',
                series: $series
            );
        }

        $this->client->loginUser($user);

        // Page 1 shows 16 most recent items
        $crawler = $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertCount(16, $crawler->filter('#myTable tbody tr'));
        self::assertStringContainsString('Sermon Number 18', (string) $this->client->getResponse()->getContent());
        self::assertStringNotContainsString('Sermon Number 01', (string) $this->client->getResponse()->getContent());

        // Page 2 shows remaining 2 items
        $crawler = $this->client->request('GET', '/?page=2');
        self::assertResponseIsSuccessful();
        self::assertCount(2, $crawler->filter('#myTable tbody tr'));
        self::assertStringContainsString('Sermon Number 01', (string) $this->client->getResponse()->getContent());
    }

    public function testSearchFiltersByTitleReadingSpeakerAndSeries(): void
    {
        $user = $this->createUser('member1');
        $series = $this->createSeries('Colossians');

        $this->createEvent(
            date: new \DateTime('2025-02-02'),
            title: 'Supremacy of Christ',
            reading: 'Colossians 1:15-20',
            speaker: 'Allan Huxtable',
            series: $series
        );
        $this->createEvent(
            date: new \DateTime('2025-02-09'),
            title: 'Faith Alone',
            reading: 'Galatians 3:1-14',
            speaker: 'Derek Sparrow'
        );

        $this->client->loginUser($user);
        $this->client->request('GET', '/?q=Supremacy');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Supremacy of Christ', $content);
        self::assertStringNotContainsString('Faith Alone', $content);
    }

    public function testSermonsRedirectRoute(): void
    {
        $user = $this->createUser('member1');
        $this->client->loginUser($user);

        $this->client->request('GET', '/sermons');
        self::assertResponseStatusCodeSame(301);
        self::assertResponseRedirects('http://localhost/', 301);
    }

    public function testListOfSeriesGroupsBibleBooksAndOtherSeries(): void
    {
        $user = $this->createUser('member1');
        $this->createBibleBook('Romans', 45);
        $this->createSeries('Romans', complete: false, author: 'Roger March');
        $this->createSeries('Church Life', complete: true, author: 'Derek Sparrow', startDate: new \DateTime('2023-01-01'));
        $this->createSeries('Visiting Speaker', complete: false);

        $this->client->loginUser($user);
        $this->client->request('GET', '/listofseries');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Romans - Roger March', $content);
        self::assertStringContainsString('Church Life - Derek Sparrow', $content);
        self::assertStringContainsString('(2023)', $content);
        self::assertStringContainsString('Visiting Speaker', $content);
    }

    public function testFilterBySeriesUuidAndSpeaker(): void
    {
        $user = $this->createUser('member1');
        $series = $this->createSeries('Hebrews');
        $this->createEvent(title: 'Better Covenant', speaker: 'Farkhad Makhmudov', series: $series);
        $this->createEvent(title: 'Other Message', speaker: 'Roy Moffatt');

        $this->client->loginUser($user);

        $this->client->request('GET', '/series/' . $series->getUuid()->toString());
        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Better Covenant', $content);
        self::assertStringNotContainsString('Other Message', $content);

        $this->client->request('GET', '/speaker/Roy%20Moffatt');
        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Other Message', $content);
        self::assertStringNotContainsString('Better Covenant', $content);
    }

    public function testListOfSeriesLoadsWithoutVisitingSpeakerSeries(): void
    {
        $user = $this->createUser('member1');
        $this->createSeries('Acts');

        $this->client->loginUser($user);
        $this->client->request('GET', '/listofseries');

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Acts', (string) $this->client->getResponse()->getContent());
    }

    public function testAdminCanViewSermonsHomepageWithRelativeAdminLinks(): void
    {
        $admin = $this->createUser('admin1', 'secret123', ['ROLE_ADMIN']);
        $this->createEvent(title: 'Admin Visible Sermon');

        $this->client->loginUser($admin);
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Admin Visible Sermon', $content);
        self::assertStringContainsString('/admin?crudAction=new', $content);
        self::assertStringNotContainsString('https://members.wecmk.org/admin', $content);
    }

    public function testInvalidPaginationAndSeriesUuidHandledGracefully(): void
    {
        $user = $this->createUser('member1');
        $this->createEvent(title: 'Edge Case Sermon');
        $this->client->loginUser($user);

        $this->client->request('GET', '/?page=-5');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/?page=abc');
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/series/not-a-valid-uuid');
        self::assertResponseStatusCodeSame(404);
    }

    public function testSearchOrdersNewestFirstAndPaginatesWithQueryPreserved(): void
    {
        $user = $this->createUser('member1');
        $primarySeries = $this->createSeries('Psalms');
        $secondarySeries = $this->createSeries('Evening Ministry');

        for ($i = 1; $i <= 18; ++$i) {
            $event = $this->createEvent(
                date: new \DateTime(sprintf('2025-03-%02d', $i)),
                apm: 'PM',
                title: sprintf('Psalm Study %02d', $i),
                reading: sprintf('Psalm %d', $i),
                speaker: 'Roger March',
                series: $primarySeries
            );
            $event->addSeries($secondarySeries);
        }
        $this->em->flush();

        $this->client->loginUser($user);

        // Page 1 returns 16 newest matching results in DESC date order and preserves all series on each event
        $crawler = $this->client->request('GET', '/?q=Psalm%20Study');
        self::assertResponseIsSuccessful();
        self::assertCount(16, $crawler->filter('#myTable tbody tr'));
        $page1Html = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('Psalm Study 18', $page1Html);
        self::assertStringNotContainsString('Psalm Study 01', $page1Html);
        self::assertStringContainsString('Evening Ministry', $page1Html);
        self::assertStringContainsString('q=Psalm', $page1Html);

        // Page 2 returns the remaining 2 oldest matching results
        $crawler = $this->client->request('GET', '/?q=Psalm%20Study&page=2');
        self::assertResponseIsSuccessful();
        self::assertCount(2, $crawler->filter('#myTable tbody tr'));
        self::assertStringContainsString('Psalm Study 01', (string) $this->client->getResponse()->getContent());
    }

    public function testSermonsListingsAvoidNPlusOneQueriesAndRedundantSeriesLookups(): void
    {
        $user = $this->createUser('member1');
        $seriesA = $this->createSeries('Ephesians');
        $seriesB = $this->createSeries('Visiting Speakers');
        $audioType = $this->createAttachmentType('sermon-recording', 'Sermon', true);
        $notesType = $this->createAttachmentType('sermon-notes', 'Notes', true);

        for ($i = 1; $i <= 12; ++$i) {
            $event = $this->createEvent(
                date: new \DateTime(sprintf('2025-04-%02d', $i)),
                title: sprintf('Grace Message %02d', $i),
                series: $seriesA
            );
            $this->createAttachment($event, $audioType, 'audio-' . $i, isPublic: true, complete: true);
            $this->createAttachment($event, $notesType, 'notes-' . $i, isPublic: true, complete: true, mimeType: 'application/pdf', extension: '.pdf');
        }
        $this->em->clear();

        $this->client->loginUser($user);
        /** @var \Symfony\Contracts\Service\ResetInterface $servicesResetter */
        $servicesResetter = static::getContainer()->get('services_resetter');
        $servicesResetter->reset();
        $this->client->enableProfiler();
        $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();

        $profile = $this->client->getProfile();
        self::assertNotNull($profile);
        /** @var \Doctrine\Bundle\DoctrineBundle\DataCollector\DoctrineDataCollector $dbCollector */
        $dbCollector = $profile->getCollector('db');
        // With 12 sermons * (series + 2 attachments + types), N+1 would fire >30 queries; eager joins keep total <= 6
        self::assertLessThanOrEqual(6, $dbCollector->getQueryCount());

        // /listofseries must not issue extra Visiting Speaker(s) SELECT queries
        $this->client->enableProfiler();
        $this->client->request('GET', '/listofseries');
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Visiting Speakers', (string) $this->client->getResponse()->getContent());

        $seriesProfile = $this->client->getProfile();
        self::assertNotNull($seriesProfile);
        /** @var \Doctrine\Bundle\DoctrineBundle\DataCollector\DoctrineDataCollector $seriesDbCollector */
        $seriesDbCollector = $seriesProfile->getCollector('db');
        // Only user reload + bible_books + series findAll (<= 3 queries)
        self::assertLessThanOrEqual(3, $seriesDbCollector->getQueryCount());
    }

    public function testOnlyDownloadableAttachmentsRenderWithUniqueIdsAndCleanMarkup(): void
    {
        $user = $this->createUser('member1');
        $audioType = $this->createAttachmentType('sermon-recording', 'Sermon', true);
        $event = $this->createEvent(
            title: 'Downloadable Check Sermon',
            youTubeLink: 'https://youtu.be/example123'
        );

        $downloadable = $this->createAttachment($event, $audioType, 'ready-audio', isPublic: true, complete: true);
        $incomplete = $this->createAttachment($event, $audioType, 'partial-audio', isPublic: true, complete: false);
        $private = $this->createAttachment($event, $audioType, 'private-audio', isPublic: false, complete: true);

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();

        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('id="download-' . $downloadable->getUuid()->toString() . '"', $content);
        self::assertStringContainsString('id="stream-' . $downloadable->getUuid()->toString() . '"', $content);
        self::assertStringNotContainsString($incomplete->getUuid()->toString(), $content);
        self::assertStringNotContainsString($private->getUuid()->toString(), $content);
        self::assertStringNotContainsString("ga('send'", $content);
        self::assertStringNotContainsString('glyphicon', $content);
        self::assertCount(1, $crawler->filter('#download-' . $downloadable->getUuid()->toString()));
        self::assertCount(1, $crawler->filter('#stream-' . $downloadable->getUuid()->toString()));
    }
}
