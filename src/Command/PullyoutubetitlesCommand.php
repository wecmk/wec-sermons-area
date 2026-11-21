<?php

namespace App\Command;

use App\Repository\EventRepository;
use App\Repository\UserRepository;
use App\Services\Google\YouTubeVideoMetadataService;
use Doctrine\ORM\EntityManagerInterface;
use Google_Service_YouTube_Video;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

#[AsCommand(
    name: 'app:pullyoutubetitlescommand',
    description: 'Pulls video titles from YouTube for events with YouTube links.',
)]
class PullyoutubetitlesCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly EventRepository $eventRepository,
        private readonly TokenStorageInterface $tokenStorage,
        private readonly UserRepository $userRepository,
        private readonly YouTubeVideoMetadataService $youTubeVideoMetadataService,
        ?string $name = null
    ) {
        parent::__construct($name);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $user = $this->userRepository->findOneBy(['username' => 'samuel']);
        if ($user !== null) {
            $this->tokenStorage->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
        }

        $items = $this->eventRepository->findAll();
        $youtube = $this->youTubeVideoMetadataService->googleServiceYouTube();

        foreach ($items as $event) {
            $videoId = $this->youTubeVideoMetadataService->extractVideoId($event->getYouTubeLink());
            if ($videoId === null) {
                continue;
            }

            $listResponse = $youtube->videos->listVideos(
                'snippet,status',
                ['id' => $videoId]
            );
            $io->info('Searched for videos. Count of videos: ' . $listResponse->count());

            if ($listResponse->count() > 0) {
                /** @var Google_Service_YouTube_Video $video */
                $video = $listResponse->getItems()[0];
                $capItems = $youtube->captions->listCaptions('snippet', $video->getId());
                foreach ($capItems as $caption) {
                    $io->info($caption->getSnippet()->getName());
                }
                if (count($capItems) === 0) {
                    $io->info('no captions found for ' . $video->getId());
                }
                $io->info($event->getLegacyId() . '|' . $video->getSnippet()->getTitle());
                $youtubeTitle = str_replace('| Allan Huxtable', '', $video->getSnippet()->getTitle());
                $event->setTitle($youtubeTitle);
                $this->entityManager->persist($event);
            } else {
                $io->warning('No results found for video id: ' . $videoId);
            }
        }
        $this->entityManager->flush();

        return Command::SUCCESS;
    }
}
