<?php

declare(strict_types=1);

namespace App\Controller;

use App\DataProvider\YouTubeLiveServicesProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ApiController extends AbstractController
{
    /**
     * Returns live service YouTube links in Hydra JSON format for the public website.
     */
    #[Route('/api/you_tube_live_services', name: 'app_api_youtube_live_services')]
    public function index(YouTubeLiveServicesProvider $liveServicesProvider): JsonResponse
    {
        $collection = $liveServicesProvider->getCollection('', '')[0];

        return $this->json([
            '@context' => '/api/contexts/YouTubeLiveServices',
            '@id' => '/api/you_tube_live_services',
            '@type' => 'hydra:Collection',
            'hydra:member' => [
                [
                    '@id' => '/api/you_tube_live_services/1',
                    '@type' => 'YouTubeLiveServices',
                    'id' => 1,
                    'nextWeekAm' => $collection->getNextWeekAm() ?? '',
                    'nextWeekPm' => $collection->getNextWeekPm() ?? '',
                    'lastWeekAm' => $collection->getLastWeekAm() ?? '',
                    'lastWeekPm' => $collection->getLastWeekPm() ?? '',
                ],
            ],
            'hydra:totalItems' => 1,
        ], Response::HTTP_OK);
    }
}
