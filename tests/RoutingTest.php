<?php

declare(strict_types=1);

namespace App\Tests;

use App\Routing;
use App\Tests\Support\RoutingTestController;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Routing::class)]
final class RoutingTest extends TestCase
{
    protected function setUp(): void
    {
        RoutingTestController::$calls = [];
    }

    protected function tearDown(): void
    {
        RoutingTestController::$calls = [];
    }

    public function testDispatchesStaticRoute(): void
    {
        $routing = new Routing();
        $routing->get('/', RoutingTestController::class, 'index');

        self::assertTrue($routing->dispatch('GET', '/'));
        self::assertSame([['index', []]], RoutingTestController::$calls);
    }

    public function testDispatchesNumericParameterAsInt(): void
    {
        $routing = new Routing();
        $routing->get('/cards/{id}', RoutingTestController::class, 'show');

        self::assertTrue($routing->dispatch('GET', '/cards/42'));
        self::assertSame([['show', ['id' => 42]]], RoutingTestController::$calls);
    }

    public function testDispatchesMultipleNumericParameters(): void
    {
        $routing = new Routing();
        $routing->get('/pair/{first}/{second}', RoutingTestController::class, 'pair');

        self::assertTrue($routing->dispatch('GET', '/pair/7/9'));
        self::assertSame([['pair', ['first' => 7, 'second' => 9]]], RoutingTestController::$calls);
    }

    public function testIgnoresQueryStringWhenMatchingRoute(): void
    {
        $routing = new Routing();
        $routing->get('/cards/{id}', RoutingTestController::class, 'show');

        self::assertTrue($routing->dispatch('GET', '/cards/15?page=2'));
        self::assertSame([['show', ['id' => 15]]], RoutingTestController::$calls);
    }

    public function testRejectsNonNumericRouteParameter(): void
    {
        $routing = new Routing();
        $routing->get('/cards/{id}', RoutingTestController::class, 'show');

        self::assertFalse($routing->dispatch('GET', '/cards/abc'));
        self::assertSame([], RoutingTestController::$calls);
    }

    public function testRejectsUnknownRoute(): void
    {
        $routing = new Routing();
        $routing->get('/cards', RoutingTestController::class, 'index');

        self::assertFalse($routing->dispatch('GET', '/unknown'));
        self::assertSame([], RoutingTestController::$calls);
    }

    public function testRejectsTrailingSlashMismatch(): void
    {
        $routing = new Routing();
        $routing->get('/cards/{id}', RoutingTestController::class, 'show');

        self::assertFalse($routing->dispatch('GET', '/cards/42/'));
        self::assertSame([], RoutingTestController::$calls);
    }

    public function testMatchesRequestMethod(): void
    {
        $routing = new Routing();
        $routing->post('/submit', RoutingTestController::class, 'index');

        self::assertFalse($routing->dispatch('GET', '/submit'));
        self::assertSame([], RoutingTestController::$calls);
        self::assertTrue($routing->dispatch('POST', '/submit'));
        self::assertSame([['index', []]], RoutingTestController::$calls);
    }

    public function testRejectsControllerThatIsNotAppController(): void
    {
        $routing = new Routing();
        $routing->get('/invalid', \stdClass::class, 'index');

        $this->expectException(\RuntimeException::class);
        $routing->dispatch('GET', '/invalid');
    }

    public function testReturnsFalseWithoutRoutes(): void
    {
        $routing = new Routing();

        self::assertFalse($routing->dispatch('GET', '/'));
    }
}
