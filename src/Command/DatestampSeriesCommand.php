<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Event;
use App\Repository\EventRepository;
use App\Repository\SeriesRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:datestampseries',
    description: 'Sets the start and end dates for series.',
)]
class DatestampSeriesCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SeriesRepository $seriesRepository,
        private readonly EventRepository $eventRepository,
        ?string $name = null,
    ) {
        parent::__construct($name);
    }

    protected function configure(): void
    {
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        foreach ($this->seriesRepository->findAll() as $series) {
            $io->info((string) $series->getName());

            $startingEventList = $this->eventRepository->findBySeries($series, 'ASC', 1);
            $endingEventList = $this->eventRepository->findBySeries($series, 'DESC', 1);

            if ($startingEventList !== []) {
                $series->setStartDate($startingEventList[0]->getDate());
            }

            if ($series->getComplete() && $endingEventList !== []) {
                $series->setEndDate($endingEventList[0]->getDate());
            }

            if ($series->getEndDate() !== null && $series->getEndDate()->getTimestamp() < strtotime('-2 year', time())) {
                $series->setComplete(true);
            }

            $series->setName(trim((string) $series->getName()));

            $seriesSpeakers = array_map(
                static fn (Event $object): string => trim((string) $object->getSpeaker()),
                $this->eventRepository->findBySeries($series)
            );
            $seriesSpeakers = array_values(array_unique(array_filter(
                $seriesSpeakers,
                static fn (string $speaker): bool => $speaker !== ''
            )));

            $uniqueSpeakerCount = count($seriesSpeakers);
            if ($uniqueSpeakerCount > 0 && $uniqueSpeakerCount < 3) {
                $io->success('Set Author: ' . $seriesSpeakers[0]);
                $series->setAuthor($seriesSpeakers[0]);
            } elseif ($uniqueSpeakerCount >= 3) {
                $io->warning('Speaker Count >= 3 ' . implode('|', $seriesSpeakers));
            }

            $this->entityManager->persist($series);
        }

        $this->entityManager->flush();

        $io->success('Series start dates, end dates, and authors updated.');

        return Command::SUCCESS;
    }
}
