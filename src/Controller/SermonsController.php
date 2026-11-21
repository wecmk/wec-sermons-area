<?php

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
        private readonly SeriesRepository $seriesRepository
    ) {
    }

    #[Route(path: '/', name: 'home')]
    public function index(Request $request, EventSearchService $search): Response
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = $this->itemsPerPage;

        $searchQuery = trim((string) $request->query->get('q', ''));
        $searchQuery = ($searchQuery === '') ? $this->searchAllQuery : $searchQuery;

        if ($searchQuery === $this->searchAllQuery) {
            $results = $search->findAllWithPagination($page, $limit);
            $resultsCount = (int) $search->searchMaxPagesItems();

            $searchQueryDisplay = ($searchQuery === '*') ? '' : $searchQuery;

            $startPages = ($page - 10) > 0 ? $page - 10 : 1;
            $maxPages = max(1, (int) ceil($resultsCount / $limit));
            $maxPagesToDisplay = $maxPages > $page + 10 ? $page + 10 : $maxPages;

            return $this->render('sermons/index.html.twig', [
                'results' => $results,
                'enablePagination' => true,
                'searchQuery' => $searchQueryDisplay,
                'startPages' => $startPages,
                'maxPages' => $maxPagesToDisplay,
                'maxPagesToDisplay' => $maxPages,
                'thisPage' => $page,
            ]);
        }

        $results = $search->search($searchQuery);

        return $this->render('sermons/index.html.twig', [
            'results' => $results,
            'searchQuery' => $searchQuery,
            'showReset' => true,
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
            'results' => $search->searchBySeriesUuid($parsedUuid),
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
        $books = $this->booksService->asBibleNameArray();
        $allSeries = $this->seriesRepository->findAll();
        $seriesFromBibleBooks = [];
        $seriesOther = [];
        foreach ($allSeries as $series) {
            if (in_array($series->getName(), $books, true)) {
                $seriesFromBibleBooks[] = $series;
            } else {
                $seriesOther[] = $series;
            }
        }
        usort($seriesFromBibleBooks, fn (Series $a, Series $b) => (string) $a->getName() <=> (string) $b->getName());
        usort($seriesOther, fn (Series $a, Series $b) => (string) $a->getName() <=> (string) $b->getName());
        $visitingSpeakerSeries = $this->seriesRepository->findOneBy(['name' => 'Visiting Speaker'])
            ?? $this->seriesRepository->findOneBy(['name' => 'Visiting Speakers']);

        return $this->render('sermons/list_of_series.html.twig', [
            'books' => $seriesFromBibleBooks,
            'seriesList' => $seriesOther,
            'visitingSpeakerSeries' => $visitingSpeakerSeries,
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
