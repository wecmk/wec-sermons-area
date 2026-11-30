<?php

namespace App\DataProvider;

use App\Entity\Event;
use App\Entity\YouTubeLiveServices;
use App\Repository\EventRepository;

class YouTubeLiveServicesProvider
{
    public function __construct(private readonly EventRepository $eventRepository)
    {
    }

    /**
     * @return list<YouTubeLiveServices>
     */
    public function getCollection(string $resourceClass, ?string $operationName = null): array
    {
        $response = new YouTubeLiveServices();
        $response->setId(1);
        $lastSunday = $this->getServices("Last Sunday");
        if (array_key_exists('AM', $lastSunday)) {
            $response->setLastWeekAm($lastSunday['AM']);
        }
        if (array_key_exists('PM', $lastSunday)) {
            $response->setLastWeekPm($lastSunday['PM']);
        }

        $searchText = (date('D') === 'Sun') ? "Today" : "Next Sunday";
        $nextSunday = $this->getServices($searchText);
        if ($nextSunday !== []) {
            if (array_key_exists("AM", $nextSunday)) {
                $response->setNextWeekAm($nextSunday['AM']);
            }
            if (array_key_exists("PM", $nextSunday)) {
                $response->setNextWeekPm($nextSunday['PM']);
            }
        }

        return [$response];
    }

    /**
     * @param array<string, mixed> $context
     */
    public function supports(string $resourceClass, ?string $operationName = null, array $context = []): bool
    {
        return $resourceClass === YouTubeLiveServices::class;
    }

    /**
     * @return array<string, string>
     */
    private function getServices(string $search): array
    {
        $lastSundayServices = $this->eventRepository->servicesByDate($search);

        $response = [];
        foreach ($lastSundayServices as $event) {
            if ($event->getYouTubeLink() !== null) {
                $response[$event->getApm()] = $event->getYouTubeLink();
            }
        }
        return $response;
    }
}
