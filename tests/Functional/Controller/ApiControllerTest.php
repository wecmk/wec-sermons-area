<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Tests\Functional\DatabaseWebTestCase;

final class ApiControllerTest extends DatabaseWebTestCase
{
    public function testYouTubeLiveServicesEndpointIsPublicAndReturnsSundayLinks(): void
    {
        $lastSunday = new \DateTime('Last Sunday');
        $nextSunday = new \DateTime((date('D') === 'Sun') ? 'Today' : 'Next Sunday');

        $this->createEvent(date: $lastSunday, apm: 'AM', youTubeLink: 'https://youtu.be/lastAm123');
        $this->createEvent(date: $lastSunday, apm: 'PM', youTubeLink: 'https://youtu.be/lastPm456');
        $this->createEvent(date: $nextSunday, apm: 'AM', youTubeLink: 'https://youtube.com/live/nextAm789');
        $this->createEvent(date: $nextSunday, apm: 'PM', youTubeLink: 'https://youtube.com/live/nextPm012');

        // Must work without authentication
        $this->client->request('GET', '/api/you_tube_live_services');

        self::assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(1, $data['hydra:totalItems']);
        $member = $data['hydra:member'][0];
        self::assertSame('https://youtu.be/lastAm123', $member['lastWeekAm']);
        self::assertSame('https://youtu.be/lastPm456', $member['lastWeekPm']);
        self::assertSame('https://youtube.com/live/nextAm789', $member['nextWeekAm']);
        self::assertSame('https://youtube.com/live/nextPm012', $member['nextWeekPm']);
    }

    public function testYouTubeLiveServicesProperlyEscapesQuotesAndBackslashes(): void
    {
        $lastSunday = new \DateTime('Last Sunday');
        $trickyLink = 'https://youtube.com/watch?v=abc"def\\ghi';

        $this->createEvent(date: $lastSunday, apm: 'AM', youTubeLink: $trickyLink);

        $this->client->request('GET', '/api/you_tube_live_services');

        self::assertResponseIsSuccessful();
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        $member = $data['hydra:member'][0];
        self::assertSame($trickyLink, $member['lastWeekAm']);
        self::assertSame('', $member['lastWeekPm']);
        self::assertSame('', $member['nextWeekAm']);
        self::assertSame('', $member['nextWeekPm']);
    }
}
