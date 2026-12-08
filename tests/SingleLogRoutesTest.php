<?php

declare(strict_types=1);

namespace Arcanedev\LogViewer\Tests;

use Arcanedev\LogViewer\Exceptions\FilesystemException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SingleLogRoutesTest extends TestCase
{
    /* -----------------------------------------------------------------
     |  Main Methods
     | -----------------------------------------------------------------
     */

    protected function getEnvironmentSetUp($app): void
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('log-viewer.storage-path', realpath(static::fixturePath('single-logs')));
        $app['config']->set('log-viewer.single.enabled', true);
    }

    /* -----------------------------------------------------------------
     |  Tests
     | -----------------------------------------------------------------
     */

    #[Test]
    public function it_shows_single_log_dates_on_the_dashboard(): void
    {
        $this->get(route('log-viewer::dashboard'))->assertSuccessful();
    }

    #[Test]
    #[DataProvider('provideThemes')]
    public function it_hides_download_and_delete_for_single_log_dates_in_the_list(string $theme): void
    {
        $this->app['config']->set('log-viewer.theme', $theme);

        $this->get(route('log-viewer::logs.list'))
             ->assertSuccessful()
             ->assertSee(route('log-viewer::logs.show', ['2015-01-03']))
             ->assertSee(route('log-viewer::logs.show', ['2015-01-01']))
             ->assertSee(route('log-viewer::logs.download', ['2015-01-02']))
             ->assertSee('data-log-date="2015-01-02"', false)
             ->assertDontSee(route('log-viewer::logs.download', ['2015-01-03']))
             ->assertDontSee(route('log-viewer::logs.download', ['2015-01-01']))
             ->assertDontSee('data-log-date="2015-01-01"', false);
    }

    #[Test]
    #[DataProvider('provideThemesWithDeleteTrigger')]
    public function it_shows_a_single_log_date_without_download_and_delete(string $theme, string $deleteTrigger): void
    {
        $this->app['config']->set('log-viewer.theme', $theme);

        $this->get(route('log-viewer::logs.show', ['2015-01-03']))
             ->assertSuccessful()
             ->assertSee('Single debug on day three.')
             ->assertDontSee(route('log-viewer::logs.download', ['2015-01-03']))
             ->assertDontSee($deleteTrigger, false);
    }

    #[Test]
    #[DataProvider('provideThemesWithDeleteTrigger')]
    public function it_shows_a_daily_date_with_download_and_delete(string $theme, string $deleteTrigger): void
    {
        $this->app['config']->set('log-viewer.theme', $theme);

        $this->get(route('log-viewer::logs.show', ['2015-01-02']))
             ->assertSuccessful()
             ->assertSee('Daily error on day two.')
             ->assertDontSee('Single warning on day two.')
             ->assertSee(route('log-viewer::logs.download', ['2015-01-02']))
             ->assertSee($deleteTrigger, false);
    }

    #[Test]
    public function it_filters_and_searches_a_single_log_date(): void
    {
        $this->get(route('log-viewer::logs.filter', ['2015-01-01', 'notice']))
             ->assertSuccessful()
             ->assertSee('Late single notice on day one.')
             ->assertDontSee('Single info on day one.');

        $this->get(route('log-viewer::logs.search', ['2015-01-01', 'all']).'?query=info')
             ->assertSuccessful()
             ->assertSee('Single info on day one.')
             ->assertDontSee('Late single notice on day one.');
    }

    #[Test]
    public function it_must_not_download_a_single_log_date(): void
    {
        $response = $this->get(route('log-viewer::logs.download', ['2015-01-03']));

        static::assertNotInstanceOf(BinaryFileResponse::class, $response->baseResponse);
        static::assertFalse($response->isSuccessful());
    }

    #[Test]
    public function it_must_not_delete_the_single_file_through_a_single_log_date(): void
    {
        $response = $this->delete(route('log-viewer::logs.delete'), ['date' => '2015-01-03'], ['HTTP_X-Requested-With' => 'XMLHttpRequest']);

        static::assertInstanceOf(FilesystemException::class, $response->exception);
        static::assertFileExists(static::fixturePath('single-logs/laravel.log'));
    }

    /* -----------------------------------------------------------------
     |  Data Providers
     | -----------------------------------------------------------------
     */

    public static function provideThemes(): array
    {
        return array_map(fn (array $arguments) => [$arguments[0]], static::provideThemesWithDeleteTrigger());
    }

    /**
     * Themes with the markup of the control that opens the delete modal on the log page.
     */
    public static function provideThemesWithDeleteTrigger(): array
    {
        return [
            'bootstrap-3' => ['bootstrap-3', 'href="#delete-log-modal"'],
            'bootstrap-4' => ['bootstrap-4', 'href="#delete-log-modal"'],
            'bootstrap-5' => ['bootstrap-5', 'data-bs-target="#delete-log-modal"'],
        ];
    }
}
