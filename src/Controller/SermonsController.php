<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Series;
use App\Repository\SeriesRepository;
use App\Services\Books\BooksService;
use App\Services\Event\EventSearchService;
use Ramsey\Uuid\Exception\InvalidUuidStringException;
use Ramsey\Uuid\Uuid;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(path: '/', name: 'sermons_')]
class SermonsController extends AbstractController
{
    private int $itemsPerPage = 16;
    private string $searchAllQuery = '*';

    public function __construct(
        private readonly BooksService $booksService,
        private readonly SeriesRepository $seriesRepository,
    ) {
    }

    #[Route(path: '/', name: 'home')]
    public function index(Request $request, EventSearchService $search): Response
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = $this->itemsPerPage;

        $searchQuery = trim((string) $request->query->get('q', ''));
        $searchQuery = ($searchQuery === '') ? $this->searchAllQuery : $searchQuery;

        $isSearchAll = $searchQuery === $this->searchAllQuery;
        $results = $isSearchAll
            ? $search->findAllWithPagination($page, $limit)
            : $search->search($searchQuery, $page, $limit);

        $resultsCount = count($results);
        $searchQueryDisplay = $isSearchAll ? '' : $searchQuery;

        $startPages = ($page - 10) > 0 ? $page - 10 : 1;
        $maxPages = max(1, (int) ceil($resultsCount / $limit));
        $maxPagesToDisplay = $maxPages > $page + 10 ? $page + 10 : $maxPages;

        return $this->render('sermons/index.html.twig', [
            'results' => $results,
            'enablePagination' => true,
            'searchQuery' => $searchQueryDisplay,
            'showReset' => !$isSearchAll,
            'startPages' => $startPages,
            'maxPages' => $maxPagesToDisplay,
            'maxPagesToDisplay' => $maxPages,
            'thisPage' => $page,
        ]);
    }

    #[Route(path: '/series/{uuid}', name: 'list_by_series')]
    public function searchField(EventSearchService $search, SeriesRepository $seriesRepository, string $uuid): Response
    {
        try {
            $parsedUuid = Uuid::fromString($uuid);
        } catch (InvalidUuidStringException) {
            throw $this->createNotFoundException('Invalid series UUID.');
        }

        $series = $seriesRepository->findOneBy(['uuid' => $parsedUuid]);
        if ($series === null) {
            throw $this->createNotFoundException('Series not found.');
        }

        return $this->render('sermons/index.html.twig', [
            'results' => $search->searchBySeriesEntity($series),
            'series' => $series,
            'searchQuery' => '',
        ]);
    }

    #[Route(path: '/speaker/{value}', name: 'list_by_speaker')]
    public function searchSpeaker(EventSearchService $search, string $value): Response
    {
        return $this->render('sermons/index.html.twig', [
            'results' => $search->searchBySpeaker($value),
            'searchQuery' => '',
        ]);
    }

    #[Route(path: '/listofseries', name: 'list_series')]
    public function ListOfSeries(): Response
    {
        $bibleBookLookup = array_flip($this->booksService->asBibleNameArray());
        $allSeries = $this->seriesRepository->findAll();
        $seriesFromBibleBooks = [];
        $seriesOther = [];
        $visitingSpeakerSingular = null;
        $visitingSpeakerPlural = null;

        foreach ($allSeries as $series) {
            $name = (string) $series->getName();
            if (isset($bibleBookLookup[$name])) {
                $seriesFromBibleBooks[] = $series;
            } else {
                $seriesOther[] = $series;
            }

            if ($name === 'Visiting Speaker' && $visitingSpeakerSingular === null) {
                $visitingSpeakerSingular = $series;
            } elseif ($name === 'Visiting Speakers' && $visitingSpeakerPlural === null) {
                $visitingSpeakerPlural = $series;
            }
        }

        usort($seriesFromBibleBooks, static fn (Series $a, Series $b): int => (string) $a->getName() <=> (string) $b->getName());
        usort($seriesOther, static fn (Series $a, Series $b): int => (string) $a->getName() <=> (string) $b->getName());

        return $this->render('sermons/list_of_series.html.twig', [
            'books' => $seriesFromBibleBooks,
            'seriesList' => $seriesOther,
            'visitingSpeakerSeries' => $visitingSpeakerSingular ?? $visitingSpeakerPlural,
            'searchQuery' => '',
        ]);
    }

    public function convert_smart_quotes(string $string): string
    {
        $search = [chr(145), chr(146), chr(147), chr(148), chr(151)];
        $replace = ["'", "'", '"', '"', '-'];

        return str_replace($search, $replace, $string);
    }
}
