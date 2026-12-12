<?php

declare(strict_types=1);

namespace App\Tests\Unit\Controller;

use App\Controller\SermonsController;
use App\Repository\SeriesRepository;
use App\Services\Books\BooksService;
use App\Services\Event\EventSearchService;
use Doctrine\ORM\Tools\Pagination\Paginator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

final class SermonsControllerPaginationTest extends TestCase
{
    public function testIndexPassesUninvertedMaxPagesAndMaxPagesToDisplay(): void
    {
        $paginator = $this->createMock(Paginator::class);
        $paginator->method('count')->willReturn(400); // 400 / 16 = 25 pages

        $search = $this->createMock(EventSearchService::class);
        $search->expects(self::once())
            ->method('findAllWithPagination')
            ->with(1, 16)
            ->willReturn($paginator);

        $controller = new class(
            $this->createMock(BooksService::class),
            $this->createMock(SeriesRepository::class),
        ) extends SermonsController {
            public ?string $capturedView = null;

            /** @var array<string, mixed> */
            public array $capturedParams = [];

            protected function isGranted(mixed $attribute, mixed $subject = null): bool
            {
                return true;
            }

            /**
             * @param array<string, mixed> $parameters
             */
            protected function render(string $view, array $parameters = [], ?Response $response = null): Response
            {
                $this->capturedView = $view;
                $this->capturedParams = $parameters;

                return new Response();
            }
        };

        $controller->index(new Request(['page' => '1']), $search);

        self::assertSame('sermons/index.html.twig', $controller->capturedView);
        self::assertSame(1, $controller->capturedParams['thisPage']);
        self::assertSame(1, $controller->capturedParams['startPages']);
        self::assertSame(25, $controller->capturedParams['maxPages']);
        self::assertSame(11, $controller->capturedParams['maxPagesToDisplay']);
    }

    public function testIndexClampsStartPagesWhenPageExceedsTotalPages(): void
    {
        $paginator = $this->createMock(Paginator::class);
        $paginator->method('count')->willReturn(32); // 32 / 16 = 2 pages

        $search = $this->createMock(EventSearchService::class);
        $search->expects(self::once())
            ->method('findAllWithPagination')
            ->with(99, 16)
            ->willReturn($paginator);

        $controller = new class(
            $this->createMock(BooksService::class),
            $this->createMock(SeriesRepository::class),
        ) extends SermonsController {
            /** @var array<string, mixed> */
            public array $capturedParams = [];

            protected function isGranted(mixed $attribute, mixed $subject = null): bool
            {
                return true;
            }

            /**
             * @param array<string, mixed> $parameters
             */
            protected function render(string $view, array $parameters = [], ?Response $response = null): Response
            {
                $this->capturedParams = $parameters;

                return new Response();
            }
        };

        $controller->index(new Request(['page' => '99']), $search);

        self::assertSame(2, $controller->capturedParams['maxPages']);
        self::assertSame(2, $controller->capturedParams['maxPagesToDisplay']);
        self::assertSame(2, $controller->capturedParams['startPages']);
    }
}
