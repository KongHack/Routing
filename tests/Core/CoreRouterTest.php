<?php

declare(strict_types=1);

namespace GCWorld\Routing\Tests\Core;

use GCWorld\Routing\Core\CoreRouter;
use GCWorld\Routing\Core\RouteDiscoveryData;
use PHPUnit\Framework\Attributes\BackupGlobals;
use PHPUnit\Framework\TestCase;
use Redis;

final class CoreRouterTest extends TestCase
{
    #[BackupGlobals(true)]
    public function testLookupAndDispatchShareArgumentsWithoutChangingActiveRoute(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $handler = new class {
            public static array $calls = [];

            public function get(...$args): void
            {
                self::$calls[] = $args;
            }
        };
        $router = new CoreRouter('Lookup');
        $router->setRoutePrefix('/app');
        $router->forceRoutes([
            '/users/:number' => [
                'name' => 'users_show_2',
                'class' => $handler::class,
                'preArgs' => ['first', 'second'],
                'postArgs' => ['last'],
            ],
        ]);

        $route = $router->discoverRoute('https://example.org/app/users/42?tab=details#bio');
        self::assertNotNull($route);
        self::assertSame('users_show_2', $route->getRouteName());
        self::assertSame('users_show', $route->getRouteNameClean());
        self::assertSame($handler::class, $route->getHandlerClass());
        self::assertSame(['42'], $route->getMatches());
        self::assertSame(['first', 'second', '42', 'last'], $route->getArguments());
        self::assertSame([], $handler::$calls);

        $router->forward('/app/users/42');
        self::assertSame([$route->getArguments()], $handler::$calls);
        self::assertNotNull($router->discoverRoute('/app/users/7?preview'));
        self::assertNull($router->discoverRoute('/app/missing'));
        self::assertSame([$route->getArguments()], $handler::$calls);
        self::assertSame('/app/users/42', $router->getPathFull());
        self::assertSame('/users/42', $router->getPathClean());
        self::assertSame($route->getMatches(), $router->getFoundRouteArguments());
        self::assertSame($route->getRouteNameClean(), $router->getFoundRouteNameClean());
    }

    public function testUrlWithoutPathMatchesRoot(): void
    {
        $router = new CoreRouter('Root');
        $router->forceRoutes(['/' => []]);
        $route = $router->discoverRoute('https://example.org?query');
        self::assertNotNull($route);
        self::assertNull($route->getRouteName());
        self::assertNull($route->getRouteNameClean());
        self::assertNull($route->getHandlerClass());
        self::assertSame([], $route->getArguments());
        self::assertNull($router->discoverRoute('https://example.org:bad/'));
    }

    public function testDiscoveryChecksRedisUsingCleanPath(): void
    {
        $cached = new RouteDiscoveryData('/cached', ['name' => 'cached_page']);
        $redis = $this->createMock(Redis::class);
        $redis->expects(self::once())->method('hGet')
            ->with('GCROUTES:Lookup', '/cached')->willReturn(serialize($cached));
        $router = new CoreRouter('Lookup');
        $router->attachRedisCache($redis);
        $router->setRoutePrefix('/app');

        self::assertSame('cached_page', $router->discoverRoute('/app/cached?q=1')?->getRouteNameClean());
    }
}
