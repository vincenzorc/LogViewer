<?php

declare(strict_types=1);

namespace Arcanedev\LogViewer\Tests\Utilities;

use Arcanedev\LogViewer\Entities\LogEntryCollection;
use Arcanedev\LogViewer\Exceptions\FilesystemException;
use Arcanedev\LogViewer\Tests\TestCase;
use Arcanedev\LogViewer\Utilities\Filesystem;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class FilesystemSingleLogTest extends TestCase
{
    /* -----------------------------------------------------------------
     |  Properties
     | -----------------------------------------------------------------
     */

    private ?string $temporaryDirectory = null;

    /* -----------------------------------------------------------------
     |  Main Methods
     | -----------------------------------------------------------------
     */

    protected function tearDown(): void
    {
        if ($this->temporaryDirectory !== null) {
            $this->app['files']->deleteDirectory($this->temporaryDirectory);
            $this->temporaryDirectory = null;
        }

        parent::tearDown();
    }

    /* -----------------------------------------------------------------
     |  Tests
     | -----------------------------------------------------------------
     */

    #[Test]
    public function it_lists_single_log_dates_next_to_daily_dates(): void
    {
        static::assertSame(['2015-01-03', '2015-01-02', '2015-01-01'], $this->singleLogFilesystem()->dates());
    }

    #[Test]
    public function it_maps_single_log_dates_to_the_single_file_and_keeps_daily_paths(): void
    {
        static::assertSame([
            '2015-01-03' => realpath(static::fixturePath('single-logs/laravel.log')),
            '2015-01-02' => realpath(static::fixturePath('single-logs/laravel-2015-01-02.log')),
            '2015-01-01' => realpath(static::fixturePath('single-logs/laravel.log')),
        ], $this->singleLogFilesystem()->dates(true));
    }

    #[Test]
    public function it_reads_every_entry_of_a_single_log_date(): void
    {
        $raw = $this->singleLogFilesystem()->read('2015-01-01');

        static::assertStringStartsWith('[2015-01-01 10:00:00]', $raw);
        static::assertStringContainsString('#0 Single trace on day one', $raw);
        static::assertStringContainsString('Single info on day one.', $raw);
        static::assertStringContainsString('Late single notice on day one.', $raw);
        static::assertStringNotContainsString('Output written before the first log entry.', $raw);
        static::assertStringNotContainsString('day two', $raw);
        static::assertStringNotContainsString('day three', $raw);
        static::assertCount(3, LogEntryCollection::load($raw));
    }

    #[Test]
    public function it_reads_one_single_log_date_without_indexing_every_day(): void
    {
        $filesystem = $this->singleLogFilesystem();
        $filesystem->read('2015-01-01');

        $fullIndex = (new \ReflectionProperty(Filesystem::class, 'singleIndex'))->getValue($filesystem);
        $dateRanges = (new \ReflectionProperty(Filesystem::class, 'singleDateRanges'))->getValue($filesystem);

        static::assertSame([], $fullIndex);
        static::assertSame(['2015-01-01'], array_keys($dateRanges));
    }

    #[Test]
    public function it_finds_a_single_log_date_path_without_indexing_every_day(): void
    {
        $filesystem = $this->singleLogFilesystem();

        static::assertSame(
            realpath(static::fixturePath('single-logs/laravel.log')),
            $filesystem->findLogPath('2015-01-01')
        );

        $fullIndex = (new \ReflectionProperty(Filesystem::class, 'singleIndex'))->getValue($filesystem);
        $dateRanges = (new \ReflectionProperty(Filesystem::class, 'singleDateRanges'))->getValue($filesystem);

        static::assertSame([], $fullIndex);
        static::assertSame(['2015-01-01'], array_keys($dateRanges));
        static::assertSame(
            realpath(static::fixturePath('single-logs/laravel-2015-01-02.log')),
            $filesystem->findLogPath('2015-01-02')
        );
        static::assertNull($filesystem->findLogPath('2015-01-04'));
    }

    #[Test]
    public function it_builds_the_full_single_log_index_after_reading_one_day(): void
    {
        $filesystem = $this->singleLogFilesystem();

        static::assertStringContainsString('Single error on day one.', $filesystem->read('2015-01-01'));
        static::assertSame(['2015-01-03', '2015-01-02', '2015-01-01'], $filesystem->dates());

        $fullIndex = (new \ReflectionProperty(Filesystem::class, 'singleIndex'))->getValue($filesystem);

        static::assertArrayHasKey('2015-01-01', $fullIndex);
        static::assertArrayHasKey('2015-01-02', $fullIndex);
        static::assertArrayHasKey('2015-01-03', $fullIndex);
    }

    #[Test]
    public function it_reads_the_daily_file_when_a_date_also_has_one(): void
    {
        $raw = $this->singleLogFilesystem()->read('2015-01-02');

        static::assertStringContainsString('Daily error on day two.', $raw);
        static::assertStringNotContainsString('Single warning on day two.', $raw);
    }

    #[Test]
    public function it_does_not_resolve_a_file_path_for_a_single_log_date(): void
    {
        $this->expectException(FilesystemException::class);

        $this->singleLogFilesystem()->path('2015-01-03');
    }

    #[Test]
    public function it_does_not_delete_the_single_file_for_a_single_log_date(): void
    {
        try {
            $this->singleLogFilesystem()->delete('2015-01-03');

            static::fail('Deleting a single log date must throw a FilesystemException.');
        }
        catch (FilesystemException) {
            static::assertFileExists(static::fixturePath('single-logs/laravel.log'));
        }
    }

    #[Test]
    #[DataProvider('provideTraversalDates')]
    public function it_must_not_read_a_file_outside_the_logs_directory(string $date): void
    {
        $this->expectException(FilesystemException::class);

        $this->singleLogFilesystem()->read($date);
    }

    #[Test]
    public function it_ignores_the_single_file_when_single_logs_are_disabled(): void
    {
        $filesystem = $this->singleLogFilesystem()->setSingleFilename(null);

        static::assertSame(['2015-01-02'], $filesystem->dates());
    }

    #[Test]
    public function it_ignores_a_missing_single_file(): void
    {
        $filesystem = $this->singleLogFilesystem()->setSingleFilename('missing.log');

        static::assertSame(['2015-01-02'], $filesystem->dates());
    }

    #[Test]
    public function it_refreshes_the_single_log_index_when_the_file_changes(): void
    {
        $directory  = $this->makeTemporaryDirectory();
        $singleLog  = $directory.DIRECTORY_SEPARATOR.'laravel.log';
        $filesystem = (new Filesystem($this->app['files'], $directory))->setSingleFilename('laravel.log');

        file_put_contents($singleLog, "[2015-02-01 10:00:00] testing.INFO: First day.\n");

        static::assertSame(['2015-02-01'], $filesystem->dates());

        file_put_contents($singleLog, "[2015-02-02 10:00:00] testing.INFO: Second day.\n", FILE_APPEND);

        static::assertSame(['2015-02-02', '2015-02-01'], $filesystem->dates());
        static::assertStringContainsString('Second day.', $filesystem->read('2015-02-02'));
    }

    #[Test]
    public function it_clears_daily_files_only(): void
    {
        $directory  = $this->makeTemporaryDirectory();
        $filesystem = (new Filesystem($this->app['files'], $directory))->setSingleFilename('laravel.log');

        file_put_contents($directory.DIRECTORY_SEPARATOR.'laravel.log', "[2015-02-01 10:00:00] testing.INFO: Single.\n");
        file_put_contents($directory.DIRECTORY_SEPARATOR.'laravel-2015-02-02.log', "[2015-02-02 10:00:00] testing.INFO: Daily.\n");

        static::assertTrue($filesystem->clear());
        static::assertFileExists($directory.DIRECTORY_SEPARATOR.'laravel.log');
        static::assertFileDoesNotExist($directory.DIRECTORY_SEPARATOR.'laravel-2015-02-02.log');
        static::assertSame(['2015-02-01'], $filesystem->dates());
    }

    /* -----------------------------------------------------------------
     |  Other Methods
     | -----------------------------------------------------------------
     */

    private function singleLogFilesystem(): Filesystem
    {
        return (new Filesystem($this->app['files'], static::fixturePath('single-logs')))
            ->setSingleFilename('laravel.log');
    }

    private function makeTemporaryDirectory(): string
    {
        $this->temporaryDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'log-viewer-'.bin2hex(random_bytes(8));

        $this->app['files']->makeDirectory($this->temporaryDirectory);

        return $this->temporaryDirectory;
    }
}
