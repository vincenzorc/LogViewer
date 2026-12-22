<?php

declare(strict_types=1);

namespace Arcanedev\LogViewer\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class     RoutesTest
 *
 * @author   ARCANEDEV <arcanedev.maroc@gmail.com>
 */
class RoutesTest extends TestCase
{
    /* -----------------------------------------------------------------
     |  Tests
     | -----------------------------------------------------------------
     */

    #[Test]
    public function it_can_see_dashboard_page(): void
    {
        $response = $this->get(route('log-viewer::dashboard'));
        $response->assertSuccessful();

        static::assertStringContainsString(
            '<h1>Dashboard</h1>',
            $response->getContent()
        );
    }

    #[Test]
    public function it_can_see_logs_page(): void
    {
        $response = $this->get(route('log-viewer::logs.list'));
        $response->assertSuccessful();

        static::assertStringContainsString(
            '<h1>Logs</h1>',
            $response->getContent()
        );
        // TODO: Add more assertion => list all logs
    }

    #[Test]
    public function it_can_show_a_log_page(): void
    {
        $date = '2015-01-01';

        $response = $this->get(route('log-viewer::logs.show', [$date]));
        $response->assertSuccessful();

        static::assertStringContainsString(
            "<h1>Log [{$date}]</h1>",
            $response->getContent()
        );
        // TODO: Add more assertion => list all log entries
    }

    #[Test]
    public function it_can_see_a_filtered_log_entries_page(): void
    {
        $date     = '2015-01-01';
        $level    = 'error';

        $response = $this->get(route('log-viewer::logs.filter', [$date, $level]));
        $response->assertSuccessful();

        static::assertStringContainsString(
            "<h1>Log [{$date}]</h1>",
            $response->getContent()
        );
        // TODO: Add more assertion => log entries is filtered by a level
    }

    #[Test]
    public function it_can_search_if_log_entries_contains_same_header_page(): void
    {
        $date     = '2015-01-01';
        $level    = 'all';
        $query    = 'This is an error log.';

        $response = $this->get(route('log-viewer::logs.search', compact('date', 'level', 'query')));
        $response->assertSuccessful();

        /** @var \Illuminate\View\View $view */
        $view = $response->getOriginalContent();

        static::assertArrayHasKey('entries', $view->getData());

        /** @var  \Illuminate\Pagination\LengthAwarePaginator  $entries */
        $entries = $view->getData()['entries'];

        static::assertCount(1, $entries);
    }

    #[Test]
    public function it_can_search_using_shuffled_query(): void
    {
        $date     = '2015-01-01';
        $level    = 'all';
        $query    = explode(' ', 'This is a error log');
        shuffle($query);
        $query    = implode(' ', $query);

        $response = $this->get(route('log-viewer::logs.search', compact('date', 'level', 'query')));
        $response->assertSuccessful();

        /** @var \Illuminate\View\View $view */
        $view = $response->getOriginalContent();

        static::assertArrayHasKey('entries', $view->getData());

        /** @var  \Illuminate\Pagination\LengthAwarePaginator  $entries */
        $entries = $view->getData()['entries'];

        static::assertCount(1, $entries);
    }

    #[Test]
    public function it_can_search_using_case_insensitive_query(): void
    {
        $date     = '2015-01-01';
        $level    = 'all';
        $query    = explode(' ', 'ThiS Is A ErROr loG');
        shuffle($query);
        $query    = implode(' ', $query);

        $response = $this->get(route('log-viewer::logs.search', compact('date', 'level', 'query')));
        $response->assertSuccessful();

        /** @var \Illuminate\View\View $view */
        $view = $response->getOriginalContent();

        static::assertArrayHasKey('entries', $view->getData());

        /** @var  \Illuminate\Pagination\LengthAwarePaginator  $entries */
        $entries = $view->getData()['entries'];

        static::assertCount(1, $entries);
    }

    #[Test]
    public function it_can_still_search_if_extra_spacing_is_in_query(): void
    {
        $date     = '2015-01-01';
        $level    = 'all';
        $query    = explode(' ', 'ThiS  Is  A  ErROr  loG');
        shuffle($query);
        $query    = implode(' ', $query);

        $response = $this->get(route('log-viewer::logs.search', compact('date', 'level', 'query')));
        $response->assertSuccessful();

        /** @var \Illuminate\View\View $view */
        $view = $response->getOriginalContent();

        static::assertArrayHasKey('entries', $view->getData());

        /** @var  \Illuminate\Pagination\LengthAwarePaginator  $entries */
        $entries = $view->getData()['entries'];

        static::assertCount(1, $entries);
    }

    #[Test]
    public function it_can_search_accented_context_text(): void
    {
        $directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'log-viewer-search-'.bin2hex(random_bytes(8));

        $this->app['files']->makeDirectory($directory);
        file_put_contents(
            $directory.DIRECTORY_SEPARATOR.'laravel-2015-01-01.log',
            "[2015-01-01 10:00:00] local.ERROR: New user {\"name\":\"niño\",\"note\":\"cierre } y \\\"comilla\\\"\"}\n"
        );
        $this->app['config']->set('log-viewer.storage-path', $directory);

        try {
            $response = $this->get(route('log-viewer::logs.search', ['2015-01-01', 'all']).'?'.http_build_query([
                'query' => 'niño',
            ]));

            $response->assertSuccessful();
            $response->assertSee('New user');

            /** @var  \Illuminate\View\View  $view */
            $view = $response->getOriginalContent();

            /** @var  \Illuminate\Pagination\LengthAwarePaginator  $entries */
            $entries = $view->getData()['entries'];

            static::assertSame(1, $entries->total());
            static::assertSame('New user', $entries->items()[0]->header);
        }
        finally {
            $this->app['files']->deleteDirectory($directory);
        }
    }

    #[Test]
    public function it_must_redirect_if_search_query_is_not_available(): void
    {
        $date  = '2015-01-01';
        $level = 'notice';

        $this->get(route('log-viewer::logs.search', compact('date', 'level')))
             ->assertRedirect(route('log-viewer::logs.show', [$date]));
    }

    #[Test]
    #[DataProvider('provideEmptySearchQueries')]
    public function it_must_redirect_if_search_query_is_empty(string $query): void
    {
        $date  = '2015-01-01';
        $level = 'all';

        $this->get(route('log-viewer::logs.search', compact('date', 'level')).'?'.http_build_query(['query' => $query]))
             ->assertRedirect(route('log-viewer::logs.show', [$date]));
    }

    public static function provideEmptySearchQueries(): array
    {
        return [
            'empty'  => [''],
            'spaces' => ['   '],
        ];
    }

    #[Test]
    public function it_trims_the_search_query(): void
    {
        $date  = '2015-01-01';
        $level = 'all';

        $response = $this->get(
            route('log-viewer::logs.search', compact('date', 'level')).'?'.http_build_query(['query' => '  This is an error log.  '])
        );

        $response->assertSuccessful();

        /** @var  \Illuminate\View\View  $view */
        $view = $response->getOriginalContent();

        static::assertSame('This is an error log.', $view->getData()['query']);
        static::assertCount(1, $view->getData()['entries']);
    }

    #[Test]
    public function it_must_redirect_on_all_level(): void
    {
        $date     = '2015-01-01';
        $level    = 'all';

        $response = $this->get(route('log-viewer::logs.filter', [$date, $level]));

        static::assertTrue($response->isRedirection());
        static::assertEquals(302, $response->getStatusCode());
        // TODO: Add more assertion to check the redirect url
    }

    #[Test]
    public function it_can_download_a_log_page(): void
    {
        $date = '2015-01-01';

        $response = $this->get(route('log-viewer::logs.download', [$date]));
        $response->assertSuccessful();

        /** @var  \Symfony\Component\HttpFoundation\BinaryFileResponse  $base */
        $base = $response->baseResponse;

        static::assertInstanceOf(
            \Symfony\Component\HttpFoundation\BinaryFileResponse::class, $base
        );
        static::assertEquals("laravel-$date.log", $base->getFile()->getFilename());
    }

    #[Test]
    public function it_responds_not_found_when_downloading_a_missing_log(): void
    {
        $response = $this->get(route('log-viewer::logs.download', ['0000-00-00']));

        $response->assertNotFound();
        static::assertSame('Log file not found in this date [0000-00-00]', $response->exception->getMessage());
        static::assertInstanceOf(
            \Arcanedev\LogViewer\Exceptions\FilesystemException::class,
            $response->exception->getPrevious()
        );
    }

    #[Test]
    public function it_can_delete_a_log(): void
    {
        static::createDummyLog(
            $date = date('Y-m-d'),
            $path = storage_path('logs')
        );

        $this->app['config']->set(['log-viewer.storage-path' => $path]);

        $this
            ->call('DELETE', route('log-viewer::logs.delete', compact('date')), [], [], [], ['HTTP_X-Requested-With' => 'XMLHttpRequest'])
            ->assertSuccessful()
            ->assertExactJson([
                'result' => 'success',
            ])
        ;
    }

    #[Test]
    public function it_must_throw_log_not_found_exception_on_show(): void
    {
        $response = $this->get(route('log-viewer::logs.show', ['0000-00-00']));

        static::assertInstanceOf(
            \Symfony\Component\HttpKernel\Exception\HttpException::class,
            $response->exception
        );

        static::assertSame(404, $response->getStatusCode());
        static::assertSame('Log not found in this date [0000-00-00]', $response->exception->getMessage());
    }

    #[Test]
    public function it_responds_not_found_when_deleting_a_missing_log(): void
    {
        $response = $this->delete(route('log-viewer::logs.delete'), ['date' => '0000-00-00'], ['HTTP_X-Requested-With' => 'XMLHttpRequest']);

        $response->assertNotFound();
        $response->assertJson(['result' => 'error']);
        static::assertStringStartsWith('The log(s) could not be located at : ', $response->json('message'));
    }

    #[Test]
    #[DataProvider('provideInvalidDeleteDates')]
    public function it_requires_a_valid_date_to_delete_a_log(array $data): void
    {
        $response = $this->delete(route('log-viewer::logs.delete'), $data, ['HTTP_X-Requested-With' => 'XMLHttpRequest']);

        $response->assertUnprocessable();
        $response->assertExactJson([
            'result'  => 'error',
            'message' => 'The date field is required.',
        ]);
    }

    public static function provideInvalidDeleteDates(): array
    {
        return [
            'missing' => [[]],
            'null'    => [['date' => null]],
            'empty'   => [['date' => '']],
            'array'   => [['date' => ['2015-01-01']]],
        ];
    }

    #[Test]
    #[DataProvider('provideInvalidPageValues')]
    public function it_ignores_an_invalid_page_parameter(string|array $page): void
    {
        $query = http_build_query(['page' => $page]);

        $this->get(route('log-viewer::logs.list').'?'.$query)->assertSuccessful();
        $this->get(route('log-viewer::logs.show', ['2015-01-01']).'?'.$query)->assertSuccessful();
        $this->get(route('log-viewer::logs.filter', ['2015-01-01', 'error']).'?'.$query)->assertSuccessful();
        $this->get(route('log-viewer::logs.search', ['2015-01-01', 'all']).'?'.http_build_query([
            'page'  => $page,
            'query' => 'error',
        ]))->assertSuccessful();
    }

    public static function provideInvalidPageValues(): array
    {
        return [
            'non numeric' => ['abc'],
            'array'       => [['1']],
            'zero'        => ['0'],
            'negative'    => ['-2'],
        ];
    }

    #[Test]
    public function it_ignores_a_non_scalar_query_parameter(): void
    {
        $query = http_build_query(['query' => ['error']]);

        $this->get(route('log-viewer::logs.show', ['2015-01-01']).'?'.$query)->assertSuccessful();
        $this->get(route('log-viewer::logs.filter', ['2015-01-01', 'error']).'?'.$query)->assertSuccessful();
        $this->get(route('log-viewer::logs.search', ['2015-01-01', 'all']).'?'.$query)
             ->assertRedirect(route('log-viewer::logs.show', ['2015-01-01']));
    }

    #[Test]
    #[DataProvider('provideTraversalDates')]
    public function it_must_not_delete_a_file_outside_the_logs_directory(string $date): void
    {
        $probe = static::createTraversalProbe();

        try {
            $response = $this->delete(route('log-viewer::logs.delete'), compact('date'), ['HTTP_X-Requested-With' => 'XMLHttpRequest']);

            $response->assertNotFound();
            $response->assertJson(['result' => 'error']);
            static::assertFileExists($probe);
        }
        finally {
            static::deleteTraversalProbe();
        }
    }

    #[Test]
    #[DataProvider('provideTraversalDates')]
    public function it_must_not_download_a_file_outside_the_logs_directory(string $date): void
    {
        static::createTraversalProbe();

        try {
            $response = $this->get(route('log-viewer::logs.download', [$date]));

            static::assertNotInstanceOf(\Symfony\Component\HttpFoundation\BinaryFileResponse::class, $response->baseResponse);
            $response->assertNotFound();
        }
        finally {
            static::deleteTraversalProbe();
        }
    }

    #[Test]
    public function it_must_throw_method_not_allowed_on_delete(): void
    {
        $response = $this->delete(route('log-viewer::logs.delete'));
        $response->assertStatus(405);

        static::assertInstanceOf(
            \Symfony\Component\HttpKernel\Exception\HttpException::class,
            $response->exception
        );
        static::assertSame('Method Not Allowed', $response->exception->getMessage());
    }
}
