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

    #[Test]
    #[DataProvider('provideBootstrapThemes')]
    public function it_marks_the_logs_navigation_item_as_active_on_every_logs_route(string $theme): void
    {
        $this->app['config']->set('log-viewer.theme', $theme);

        $logsUrl       = preg_quote(route('log-viewer::logs.list'), '~');
        $activePattern = '~<li class="(?:nav-item )?active">\s*<a href="'.$logsUrl.'"~';
        $urls          = [
            route('log-viewer::logs.list'),
            route('log-viewer::logs.show', ['2015-01-01']),
            route('log-viewer::logs.filter', ['2015-01-01', 'error']),
            route('log-viewer::logs.search', ['2015-01-01', 'all']).'?query=error',
        ];

        foreach ($urls as $url) {
            $html = $this->get($url)->assertSuccessful()->getContent();

            static::assertMatchesRegularExpression($activePattern, $html, "The Logs tab is not active on [$url].");
        }

        $dashboard = $this->get(route('log-viewer::dashboard'))->assertSuccessful()->getContent();

        static::assertDoesNotMatchRegularExpression($activePattern, $dashboard);
    }

    #[Test]
    #[DataProvider('provideBootstrapThemes')]
    public function it_renders_a_dynamic_title_for_each_page(string $theme): void
    {
        $this->app['config']->set('log-viewer.theme', $theme);

        $pages = [
            [route('log-viewer::dashboard'), 'LogViewer - Dashboard'],
            [route('log-viewer::logs.list'), 'LogViewer - Logs'],
            [route('log-viewer::logs.show', ['2015-01-01']), 'LogViewer - Log [2015-01-01]'],
            [route('log-viewer::logs.filter', ['2015-01-01', 'error']), 'LogViewer - Log [2015-01-01] - Error'],
        ];

        foreach ($pages as [$url, $title]) {
            $html = $this->get($url)->assertSuccessful()->getContent();

            static::assertStringContainsString('<title>'.$title.'</title>', $html);
        }
    }

    #[Test]
    #[DataProvider('provideBootstrapThemes')]
    public function it_translates_the_dynamic_title(string $theme): void
    {
        $this->app['config']->set('log-viewer.theme', $theme);
        $this->app->setLocale('es');

        $dashboard = $this->get(route('log-viewer::dashboard'))->assertSuccessful()->getContent();
        static::assertStringContainsString('<title>LogViewer - Panel</title>', $dashboard);

        $filter = $this->get(route('log-viewer::logs.filter', ['2015-01-01', 'error']))->assertSuccessful()->getContent();
        static::assertStringContainsString('<title>LogViewer - Log [2015-01-01] - Errores</title>', $filter);
    }

    #[Test]
    #[DataProvider('provideBootstrapThemes')]
    public function it_treats_an_empty_query_as_no_search(string $theme): void
    {
        $this->app['config']->set('log-viewer.theme', $theme);

        foreach (['', '   '] as $query) {
            $url = route('log-viewer::logs.show', ['2015-01-01']).'?'.http_build_query(['query' => $query]);

            $response = $this->get($url);
            $response->assertSuccessful();

            $entries = $response->getOriginalContent()->getData()['entries'];
            $response->assertDontSee(__(':count results', ['count' => $entries->total()]));

            $html = $response->getContent();
            static::assertStringNotContainsString('glyphicon-remove', $html);
            static::assertStringNotContainsString('<i class="fa fa-fw fa-times"></i>', $html);
        }

        $empty = $this->get(route('log-viewer::logs.show', ['2015-01-01']).'?query=')->assertSuccessful()->getContent();
        static::assertMatchesRegularExpression('~<input[^>]*name="query"[^>]*value=""~', $empty);
    }

    #[Test]
    #[DataProvider('provideBootstrapThemes')]
    public function it_keeps_the_level_when_clearing_a_search(string $theme): void
    {
        $this->app['config']->set('log-viewer.theme', $theme);

        $buttonClasses = [
            'bootstrap-3' => 'btn btn-default',
            'bootstrap-4' => 'btn btn-secondary',
            'bootstrap-5' => 'btn btn-light',
        ];

        $filtered = $this->get(
            route('log-viewer::logs.search', ['2015-01-01', 'error']).'?'.http_build_query(['query' => 'error'])
        )->assertSuccessful()->getContent();

        static::assertStringContainsString(
            '<a href="'.route('log-viewer::logs.filter', ['2015-01-01', 'error']).'" class="'.$buttonClasses[$theme].'">',
            $filtered
        );

        $all = $this->get(
            route('log-viewer::logs.show', ['2015-01-01']).'?'.http_build_query(['query' => 'error'])
        )->assertSuccessful()->getContent();

        static::assertStringContainsString(
            '<a href="'.route('log-viewer::logs.show', ['2015-01-01']).'" class="'.$buttonClasses[$theme].'">',
            $all
        );
    }

    #[Test]
    #[DataProvider('provideBootstrapThemes')]
    public function it_shows_a_specific_message_when_a_search_has_no_results(string $theme): void
    {
        $this->app['config']->set('log-viewer.theme', $theme);

        $response = $this->get(
            route('log-viewer::logs.search', ['2015-01-01', 'all']).'?'.http_build_query(['query' => 'no-such-entry'])
        );

        $response->assertSuccessful();
        $response->assertSee(__('No log entries match your search.'));
        $response->assertDontSee(__('The list of logs is empty!'));
    }

    #[Test]
    #[DataProvider('provideBootstrapThemes')]
    public function it_shows_the_empty_list_message_when_there_are_no_entries(string $theme): void
    {
        $this->app['config']->set('log-viewer.theme', $theme);

        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'log-viewer-empty-entries-'.bin2hex(random_bytes(8));

        $this->app['files']->makeDirectory($directory);
        file_put_contents(
            $directory.DIRECTORY_SEPARATOR.'laravel-2015-01-01.log',
            "[2015-01-01 00:00:00] test.INFO: Only an info log.\n"
        );
        $this->app['config']->set('log-viewer.storage-path', $directory);

        try {
            $response = $this->get(route('log-viewer::logs.filter', ['2015-01-01', 'error']));

            $response->assertSuccessful();
            $response->assertSee(__('The list of logs is empty!'));
            $response->assertDontSee(__('No log entries match your search.'));
        }
        finally {
            $this->app['files']->deleteDirectory($directory);
        }
    }

    #[Test]
    #[DataProvider('provideBootstrapThemes')]
    public function it_renders_accessible_labels_for_icon_actions_modals_and_log_info(string $theme): void
    {
        $this->app['config']->set('log-viewer.theme', $theme);

        $logs = $this->get(route('log-viewer::logs.list'))->assertSuccessful()->getContent();

        static::assertStringContainsString('title="View log" aria-label="View log"', $logs);
        static::assertStringContainsString('title="Download" aria-label="Download"', $logs);
        static::assertStringContainsString('title="Delete" aria-label="Delete"', $logs);
        static::assertStringContainsString('role="dialog" aria-labelledby="delete-log-modal-label"', $logs);
        static::assertStringContainsString('id="delete-log-modal-label"', $logs);

        $show = $this->get(route('log-viewer::logs.show', ['2015-01-01']))->assertSuccessful()->getContent();

        static::assertStringContainsString('aria-label="Search" title="Search"', $show);
        static::assertStringContainsString('role="dialog" aria-labelledby="delete-log-modal-label"', $show);
        static::assertStringContainsString('id="delete-log-modal-label"', $show);
        static::assertStringContainsString('<th scope="col">ENV</th>', $show);

        foreach (['File path', 'Log entries', 'Size', 'Created at', 'Updated at'] as $label) {
            static::assertStringContainsString('<th scope="row">'.$label.' :</th>', $show);
        }
    }

    #[Test]
    #[DataProvider('provideBootstrapThemes')]
    public function it_renders_the_delete_modal_error_state_and_loading_reset(string $theme): void
    {
        $this->app['config']->set('log-viewer.theme', $theme);
        $this->app->setLocale('es');

        $errorMessage = json_encode(__('Unable to delete the log file.'));
        $pages        = [
            $this->get(route('log-viewer::logs.list'))->assertSuccessful()->getContent(),
            $this->get(route('log-viewer::logs.show', ['2015-01-01']))->assertSuccessful()->getContent(),
        ];

        foreach ($pages as $html) {
            static::assertStringContainsString(
                '<div class="alert alert-danger delete-log-error" role="alert" style="display: none;"></div>',
                $html
            );
            static::assertMatchesRegularExpression(
                '~errorMessage\s*=\s*'.preg_quote($errorMessage, '~').'~',
                $html
            );
            static::assertStringContainsString('resetSubmitBtn()', $html);
            static::assertStringContainsString('showError()', $html);
            static::assertStringNotContainsString("alert('AJAX ERROR", $html);
            static::assertStringNotContainsString("alert('OOPS", $html);
        }

        static::assertStringContainsString("a[href='#delete-log-modal']", $pages[0]);
        static::assertStringNotContainsString('a[href=#delete-log-modal]', $pages[0]);

        foreach ($pages as $html) {
            if ($theme === 'bootstrap-5') {
                static::assertStringContainsString('new bootstrap.Modal(deleteLogModalElt)', $html);
                static::assertStringNotContainsString("new bootstrap.Modal('div#delete-log-modal')", $html);
                static::assertStringNotContainsString('bootstrap.Button', $html);
                static::assertStringContainsString('submitBtn.disabled = true', $html);
                static::assertStringContainsString('submitBtn.dataset.loadingText || submitBtnText', $html);
            }
            else {
                static::assertStringContainsString("submitBtn.prop('disabled', true).text(submitBtn.data('loading-text') || submitBtnText)", $html);
                static::assertStringContainsString("submitBtn.prop('disabled', false).text(submitBtnText)", $html);
            }
        }
    }

    #[Test]
    #[DataProvider('provideBootstrapThemes')]
    public function it_highlights_only_the_stack_content(string $theme): void
    {
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'log-viewer-stack-'.bin2hex(random_bytes(8));

        $this->app['files']->makeDirectory($directory);
        file_put_contents(
            $directory.DIRECTORY_SEPARATOR.'laravel-2015-01-01.log',
            "[2015-01-01 00:00:00] local.ERROR: Failed {\"message\":\"Error details\"}\nStack trace:\n#0 Trace 1\n"
        );
        $this->app['config']->set('log-viewer.storage-path', $directory);
        $this->app['config']->set('log-viewer.theme', $theme);

        try {
            $html = $this->get(route('log-viewer::logs.show', ['2015-01-01']))->assertSuccessful()->getContent();

            static::assertStringContainsString('class="stack-content log-stack collapse"', $html);
            static::assertStringContainsString('class="stack-content log-context collapse"', $html);
            static::assertStringContainsString('.stack-content.log-stack', $html);
            static::assertStringNotContainsString("$('.stack-content').each", $html);
            static::assertStringNotContainsString("document.querySelectorAll('.stack-content')", $html);
        }
        finally {
            $this->app['files']->deleteDirectory($directory);
        }
    }

    public static function provideBootstrapThemes(): array
    {
        return [
            'bootstrap-3' => ['bootstrap-3'],
            'bootstrap-4' => ['bootstrap-4'],
            'bootstrap-5' => ['bootstrap-5'],
        ];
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
