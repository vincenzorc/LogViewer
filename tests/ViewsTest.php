<?php

declare(strict_types=1);

namespace Arcanedev\LogViewer\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class ViewsTest extends TestCase
{
    /* -----------------------------------------------------------------
     |  Tests
     | -----------------------------------------------------------------
     */

    #[Test]
    public function it_renders_the_bootstrap_5_theme_with_bootstrap_5_markup(): void
    {
        $this->app['config']->set('log-viewer.theme', 'bootstrap-5');

        $dashboard = $this->get(route('log-viewer::dashboard'))
            ->assertSuccessful()
            ->getContent();

        static::assertStringContainsString('class="navbar-brand me-0"', $dashboard);
        static::assertStringContainsString('data-bs-toggle="collapse"', $dashboard);
        static::assertStringContainsString('data-bs-target="#navbarNav"', $dashboard);
        static::assertStringContainsString('navbar-nav me-auto', $dashboard);
        static::assertStringNotContainsString('data-toggle=', $dashboard);
        static::assertStringNotContainsString('pull-right', $dashboard);
        static::assertStringNotContainsString('mr-auto', $dashboard);
        static::assertMatchesRegularExpression(
            '/plugins:\s*\{\s*legend:\s*\{\s*position:\s*\'bottom\'/',
            $dashboard
        );

        $logs = $this->get(route('log-viewer::logs.list'))
            ->assertSuccessful()
            ->getContent();

        static::assertStringContainsString('text-start', $logs);
        static::assertStringNotContainsString('text-left', $logs);
        static::assertStringNotContainsString('pull-right', $logs);

        $show = $this->get(route('log-viewer::logs.show', ['2015-01-01']))
            ->assertSuccessful()
            ->getContent();

        static::assertStringContainsString('float-end', $show);
        static::assertStringNotContainsString('pull-right', $show);
        static::assertStringNotContainsString('float-right', $show);
    }

    #[Test]
    public function it_renders_the_empty_logs_message_in_the_bootstrap_3_theme(): void
    {
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'log-viewer-empty-'.bin2hex(random_bytes(8));

        $this->app['files']->makeDirectory($directory);
        $this->app['config']->set('log-viewer.storage-path', $directory);
        $this->app['config']->set('log-viewer.theme', 'bootstrap-3');
        $this->app->setLocale('es');

        try {
            $response = $this->get(route('log-viewer::logs.list'));

            $response->assertSuccessful();
            $response->assertSee('La lista del log está vacía!');
            $response->assertDontSee('log-viewer::general.empty-logs');
        }
        finally {
            $this->app['files']->deleteDirectory($directory);
        }
    }

    #[Test]
    #[DataProvider('provideBootstrapThemesWithPaginationMarkup')]
    public function it_renders_pagination_with_the_theme_bootstrap_markup(string $theme, string $markup): void
    {
        $this->app['config']->set('log-viewer.theme', $theme);
        $this->app['config']->set('log-viewer.per-page', 1);

        $logs = $this->get(route('log-viewer::logs.list'))
            ->assertSuccessful()
            ->getContent();

        static::assertStringContainsString($markup, $logs);
        static::assertStringNotContainsString('dark:bg-gray-800', $logs);

        $show = $this->get(route('log-viewer::logs.show', ['2015-01-01']))
            ->assertSuccessful()
            ->getContent();

        static::assertStringContainsString($markup, $show);
        static::assertStringNotContainsString('dark:bg-gray-800', $show);
    }

    #[Test]
    #[DataProvider('provideSearchResultCountThemes')]
    public function it_shows_the_total_search_results_on_every_page(string $theme): void
    {
        $this->app['config']->set('log-viewer.theme', $theme);
        $this->app['config']->set('log-viewer.per-page', 1);

        $response = $this->get(route('log-viewer::logs.search', ['2015-01-01', 'all']).'?'.http_build_query([
            'query' => 'log',
            'page'  => 2,
        ]));

        $response->assertSuccessful();
        $response->assertSee(__(':count results', ['count' => 8]));
        $response->assertDontSee(__(':count results', ['count' => 1]));

        $entries = $response->getOriginalContent()->getData()['entries'];

        static::assertSame(8, $entries->total());
        static::assertCount(1, $entries->items());
    }

    public static function provideBootstrapThemesWithPaginationMarkup(): array
    {
        return [
            'bootstrap-3' => [
                'bootstrap-3',
                '<li class="active" aria-current="page"><span>1</span></li>',
            ],
            'bootstrap-4' => [
                'bootstrap-4',
                '<li class="page-item active" aria-current="page"><span class="page-link">1</span></li>',
            ],
            'bootstrap-5' => [
                'bootstrap-5',
                'class="d-flex justify-items-center justify-content-between"',
            ],
        ];
    }

    public static function provideSearchResultCountThemes(): array
    {
        return array_map(fn (array $arguments) => [$arguments[0]], static::provideBootstrapThemesWithPaginationMarkup());
    }
}
