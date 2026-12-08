<?php

declare(strict_types=1);

namespace Arcanedev\LogViewer\Tests\Http\Middleware;

use Arcanedev\LogViewer\Http\Middleware\Authorize;
use Arcanedev\LogViewer\Http\Routes\LogViewerRoute;
use Arcanedev\LogViewer\Tests\TestCase;
use Illuminate\Auth\GenericUser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Events\Dispatcher;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class AuthorizeTest extends TestCase
{
    /* -----------------------------------------------------------------
     |  Main Methods
     | -----------------------------------------------------------------
     */

    protected function authorizeLogViewer(): void
    {
        // Each test defines its own gate, or none at all.
    }

    /* -----------------------------------------------------------------
     |  Tests
     | -----------------------------------------------------------------
     */

    #[Test]
    public function it_allows_access_in_the_local_environment_without_a_gate(): void
    {
        $this->app['env'] = 'local';

        $this->get(route('log-viewer::dashboard'))->assertSuccessful();
    }

    #[Test]
    public function it_denies_access_outside_the_local_environment_without_a_gate(): void
    {
        $this->get(route('log-viewer::dashboard'))->assertForbidden();
    }

    #[Test]
    public function it_allows_access_when_the_gate_allows_it(): void
    {
        Gate::define(Authorize::ABILITY, fn ($user = null) => true);

        $this->get(route('log-viewer::dashboard'))->assertSuccessful();
    }

    #[Test]
    public function it_denies_access_when_the_gate_denies_it(): void
    {
        Gate::define(Authorize::ABILITY, fn ($user = null) => false);

        $this->get(route('log-viewer::dashboard'))->assertForbidden();
    }

    #[Test]
    public function it_passes_the_authenticated_user_to_the_gate(): void
    {
        $this->defineGateForUserId(7);

        $this->actingAs(new GenericUser(['id' => 7]))
             ->get(route('log-viewer::dashboard'))
             ->assertSuccessful();
    }

    #[Test]
    public function it_denies_guests_when_the_gate_requires_a_user(): void
    {
        $this->defineGateForUserId(7);

        $this->get(route('log-viewer::dashboard'))->assertForbidden();
    }

    #[Test]
    public function it_denies_deleting_a_log_without_authorization(): void
    {
        static::createDummyLog($date = date('Y-m-d'), $path = storage_path('logs'));

        try {
            $this->delete(route('log-viewer::logs.delete'), compact('date'), ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
                 ->assertForbidden();

            static::assertFileExists("{$path}/laravel-{$date}.log");
        }
        finally {
            if (is_file($dummyLog = "{$path}/laravel-{$date}.log")) {
                unlink($dummyLog);
            }
        }
    }

    #[Test]
    public function it_protects_every_log_viewer_route_with_the_web_middleware_and_the_gate(): void
    {
        $routes = array_filter(
            $this->app['router']->getRoutes()->getRoutes(),
            fn (Route $route) => str_starts_with((string) $route->getName(), 'log-viewer::')
        );

        static::assertCount(7, $routes);

        foreach ($routes as $route) {
            static::assertSame(['web', Authorize::class], $route->gatherMiddleware(), $route->getName());
        }
    }

    #[Test]
    #[DataProvider('provideConfiguredMiddleware')]
    public function it_always_appends_the_gate_to_the_configured_middleware(mixed $configured, array $expected): void
    {
        $this->app['config']->set('log-viewer.route.attributes.middleware', $configured);

        $router = new Router(new Dispatcher($this->app), $this->app);

        (new LogViewerRoute($router))->map();

        $router->getRoutes()->refreshNameLookups();

        static::assertSame($expected, $router->getRoutes()->getByName('log-viewer::dashboard')->gatherMiddleware());
    }

    public static function provideConfiguredMiddleware(): array
    {
        return [
            'custom list'   => [['web', 'auth'], ['web', 'auth', Authorize::class]],
            'single string' => ['auth', ['auth', Authorize::class]],
            'null'          => [null, [Authorize::class]],
        ];
    }

    /* -----------------------------------------------------------------
     |  Other Methods
     | -----------------------------------------------------------------
     */

    private function defineGateForUserId(int $userId): void
    {
        Gate::define(
            Authorize::ABILITY,
            fn (?Authenticatable $user = null) => $user?->getAuthIdentifier() === $userId
        );
    }
}
