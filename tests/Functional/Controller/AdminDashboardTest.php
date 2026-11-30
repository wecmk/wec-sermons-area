<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Controller\Admin\EventCrudController;
use App\Controller\Admin\SeriesCrudController;
use App\Controller\Admin\UserCrudController;
use App\Tests\Functional\DatabaseWebTestCase;

final class AdminDashboardTest extends DatabaseWebTestCase
{
    public function testRegularUserIsDeniedAccessToAdmin(): void
    {
        $member = $this->createUser('member', 'secret123', ['ROLE_USER']);
        $this->client->loginUser($member);

        $this->client->request('GET', '/admin');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/admin?crudAction=index&crudControllerFqcn=' . urlencode(EventCrudController::class));
        self::assertResponseStatusCodeSame(403);
    }

    public function testAdminDashboardAndCrudPagesLoadForAdmin(): void
    {
        $admin = $this->createUser('admin', 'secret123', ['ROLE_ADMIN']);
        $series = $this->createSeries('Acts');
        $this->createEvent(title: 'Pentecost', series: $series);

        $this->client->loginUser($admin);

        // Dashboard
        $this->client->request('GET', '/admin');
        self::assertResponseIsSuccessful();
        $dashboardContent = (string) $this->client->getResponse()->getContent();
        self::assertStringContainsString('EasyAdmin', $dashboardContent);
        self::assertStringNotContainsString('Stop impersonation', $dashboardContent);

        /** @var \Symfony\Component\Routing\RouterInterface $router */
        $router = static::getContainer()->get('router');
        self::assertSame('/admin', $router->generate('admin'));
        self::assertNull($router->getRouteCollection()->get('some_route_name'));

        // Events CRUD
        $this->client->request('GET', '/admin?crudAction=index&crudControllerFqcn=' . urlencode(EventCrudController::class));
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('WEC Members Area Admin', (string) $this->client->getResponse()->getContent());
        self::assertStringContainsString('Pentecost', (string) $this->client->getResponse()->getContent());

        // Series CRUD
        $this->client->request('GET', '/admin?crudAction=index&crudControllerFqcn=' . urlencode(SeriesCrudController::class));
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('Acts', (string) $this->client->getResponse()->getContent());

        // Users CRUD
        $this->client->request('GET', '/admin?crudAction=index&crudControllerFqcn=' . urlencode(UserCrudController::class));
        self::assertResponseIsSuccessful();
        self::assertStringContainsString('admin', (string) $this->client->getResponse()->getContent());
    }
}
