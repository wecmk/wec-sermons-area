<?php

declare(strict_types=1);

namespace App\MessageHandler;

use App\Message\UpdateYouTubeVideoMessage;
use App\Repository\EventRepository;
use App\Services\Google\YouTubeVideoMetadataService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class UpdateYouTubeVideoMessageHandler
{
    public function __construct(
        private EventRepository $eventRepository,
        private YouTubeVideoMetadataService $youTubeVideoMetadataService,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(UpdateYouTubeVideoMessage $message): void
    {
        $event = $this->eventRepository->find($message->eventId);
        if ($event === null || $event->isDeleted()) {
            return;
        }

        try {
            if ($event->getDate()->getTimestamp() > (int) strtotime('10 April 2021')) {
                $this->logger->info('EventUpdateYouTubeNotifier notified', ['eventId' => $message->eventId]);
                $this->youTubeVideoMetadataService->updateVideo($event);
            }
        } catch (\Throwable $e) {
            $this->logger->error($e->getMessage(), ['eventId' => $message->eventId, 'exception' => $e]);
        }
    }
}
