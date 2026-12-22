<?php

declare(strict_types=1);

namespace Arcanedev\LogViewer\Tests\Utilities;

use Arcanedev\LogViewer\Tests\TestCase;
use Arcanedev\LogViewer\Utilities\Filesystem;
use Arcanedev\LogViewer\Utilities\LogChecker;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class     LogCheckerTest
 *
 * @author   ARCANEDEV <arcanedev.maroc@gmail.com>
 */
class LogCheckerTest extends TestCase
{
    /* -----------------------------------------------------------------
     |  Properties
     | -----------------------------------------------------------------
     */

    /** @var  \Arcanedev\LogViewer\Utilities\LogChecker */
    private $checker;

    private ?string $temporaryDirectory = null;

    /* -----------------------------------------------------------------
     |  Main Methods
     | -----------------------------------------------------------------
     */

    protected function setUp(): void
    {
        parent::setUp();

        $this->checker = $this->app->make(\Arcanedev\LogViewer\Contracts\Utilities\LogChecker::class);
    }

    protected function tearDown(): void
    {
        if ($this->temporaryDirectory !== null) {
            $this->app['files']->deleteDirectory($this->temporaryDirectory);
            $this->temporaryDirectory = null;
        }

        unset($this->checker);

        parent::tearDown();
    }

    /* -----------------------------------------------------------------
     |  Tests
     | -----------------------------------------------------------------
     */

    #[Test]
    public function it_can_be_instantiated(): void
    {
        static::assertInstanceOf(LogChecker::class, $this->checker);
    }

    #[Test]
    public function it_must_fails(): void
    {
        static::assertFalse($this->checker->passes());
        static::assertTrue($this->checker->fails());
    }

    #[Test]
    public function it_can_get_messages(): void
    {
        $messages = $this->checker->messages();

        static::assertArrayHasKey('handler', $messages);
        static::assertArrayHasKey('files', $messages);
        static::assertEmpty($messages['handler']);
        static::assertCount(3, $messages['files']);
        static::assertArrayHasKey('laravel.log', $messages['files']);
    }

    #[Test]
    public function it_can_get_requirements(): void
    {
        $requirements = $this->checker->requirements();

        static::assertArrayHasKey('status', $requirements);
        static::assertEquals($requirements['status'], 'success');
        static::assertArrayHasKey('header', $requirements);
        static::assertEquals($requirements['header'], 'Application requirements fulfilled.');
    }

    #[Test]
    public function it_must_fail_the_requirements_on_handler(): void
    {
        config()->set('logging.default', 'stack');

        $requirements = $this->checker->requirements();

        static::assertArrayHasKey('status', $requirements);
        static::assertEquals($requirements['status'], 'failed');
        static::assertArrayHasKey('header', $requirements);
        static::assertEquals($requirements['header'], 'Application requirements failed.');
    }

    #[Test]
    public function it_rejects_the_single_handler_when_single_logs_are_disabled(): void
    {
        config()->set('logging.default', 'single');

        static::assertSame('failed', $this->checker->requirements()['status']);
        static::assertStringStartsWith(
            'You should set the log handler to `daily` mode.',
            $this->checker->messages()['handler']
        );
    }

    #[Test]
    public function it_accepts_the_single_handler_when_single_logs_are_enabled(): void
    {
        config()->set('log-viewer.single.enabled', true);
        config()->set('logging.default', 'single');

        static::assertSame('success', $this->checker->requirements()['status']);
        static::assertEmpty($this->checker->messages()['handler']);
    }

    #[Test]
    public function it_accepts_a_stack_that_contains_a_supported_channel(): void
    {
        config()->set('logging.default', 'stack');
        config()->set('logging.channels.stack', ['driver' => 'stack', 'channels' => ['slack', 'daily']]);

        static::assertSame('success', $this->checker->requirements()['status']);
    }

    #[Test]
    public function it_rejects_a_stack_without_a_supported_channel(): void
    {
        config()->set('log-viewer.single.enabled', true);
        config()->set('logging.default', 'stack');
        config()->set('logging.channels.stack', ['driver' => 'stack', 'channels' => ['slack', 'syslog']]);

        static::assertSame('failed', $this->checker->requirements()['status']);
        static::assertStringStartsWith(
            'You should set the log handler to `daily` or `single` mode.',
            $this->checker->messages()['handler']
        );
    }

    #[Test]
    public function it_reports_the_single_log_file_as_valid_when_single_logs_are_enabled(): void
    {
        config()->set('log-viewer.single.enabled', true);

        $messages = $this->checker->messages();

        static::assertArrayNotHasKey('laravel.log', $messages['files']);
        static::assertCount(2, $messages['files']);
    }

    #[Test]
    public function it_uses_the_configured_single_log_filename_even_when_single_logs_are_disabled(): void
    {
        $this->app['config']->set('logging.default', 'daily');
        $this->app['config']->set('log-viewer.single.enabled', false);
        $this->app['config']->set('log-viewer.single.filename', 'application.log');

        $filesystem = $this->makeTemporaryLogDirectory("[2015-01-01 10:00:00] testing.INFO: ok.\n");
        file_put_contents($this->temporaryDirectory.DIRECTORY_SEPARATOR.'application.log', "[2015-01-02 10:00:00] testing.INFO: ok.\n");
        file_put_contents($this->temporaryDirectory.DIRECTORY_SEPARATOR.'laravel.log', "[2015-01-03 10:00:00] testing.INFO: ok.\n");

        $checker = new LogChecker($this->app['config'], $filesystem);
        $messages = $checker->messages();

        static::assertStringContainsString('You have a single log file', $messages['files']['application.log']);
        static::assertStringContainsString('has an invalid date', $messages['files']['laravel.log']);
        static::assertFalse($checker->passes());
    }

    #[Test]
    public function it_accepts_a_custom_single_log_filename_when_single_logs_are_enabled(): void
    {
        $this->app['config']->set('logging.default', 'daily');
        $this->app['config']->set('log-viewer.single.enabled', true);
        $this->app['config']->set('log-viewer.single.filename', 'application.log');

        $filesystem = $this->makeTemporaryLogDirectory("[2015-01-01 10:00:00] testing.INFO: ok.\n");
        file_put_contents($this->temporaryDirectory.DIRECTORY_SEPARATOR.'application.log', "[2015-01-02 10:00:00] testing.INFO: ok.\n");

        $checker = new LogChecker($this->app['config'], $filesystem);

        static::assertTrue($checker->passes());
        static::assertArrayNotHasKey('application.log', $checker->messages()['files']);
    }

    #[Test]
    public function it_rejects_log_filenames_that_only_contain_the_pattern(): void
    {
        $this->app['config']->set('logging.default', 'daily');
        $this->app['config']->set('log-viewer.single.enabled', false);

        $filesystem = $this->makeTemporaryLogDirectory("[2015-01-01 10:00:00] testing.INFO: ok.\n");
        file_put_contents($this->temporaryDirectory.DIRECTORY_SEPARATOR.'prefix-laravel-2015-01-02.log', "[2015-01-02 10:00:00] testing.INFO: ok.\n");
        file_put_contents($this->temporaryDirectory.DIRECTORY_SEPARATOR.'laravel-2015-01-02.log.old.log', "[2015-01-02 10:00:00] testing.INFO: ok.\n");

        $checker = new LogChecker($this->app['config'], $filesystem);
        $messages = $checker->messages();

        static::assertStringContainsString('has an invalid date', $messages['files']['prefix-laravel-2015-01-02.log']);
        static::assertStringContainsString('has an invalid date', $messages['files']['laravel-2015-01-02.log.old.log']);
        static::assertFalse($checker->passes());
    }

    #[Test]
    public function it_fails_when_the_handler_is_not_supported_even_with_valid_log_files(): void
    {
        $filesystem = $this->makeTemporaryLogDirectory("[2015-01-01 10:00:00] testing.INFO: ok.\n");

        $this->app['config']->set('logging.default', 'syslog');

        $checker = new LogChecker($this->app['config'], $filesystem);

        static::assertSame('failed', $checker->requirements()['status']);
        static::assertFalse($checker->passes());
        static::assertTrue($checker->fails());
    }

    #[Test]
    public function it_refreshes_the_status_when_the_files_or_handler_change(): void
    {
        $filesystem = $this->makeTemporaryLogDirectory("[2015-01-01 10:00:00] testing.INFO: ok.\n");

        $this->app['config']->set('logging.default', 'daily');

        $checker = new LogChecker($this->app['config'], $filesystem);

        static::assertTrue($checker->passes());

        file_put_contents($this->temporaryDirectory.DIRECTORY_SEPARATOR.'bad.log', "not a log entry\n");

        static::assertFalse($checker->passes());

        unlink($this->temporaryDirectory.DIRECTORY_SEPARATOR.'bad.log');

        static::assertTrue($checker->passes());

        $this->app['config']->set('logging.default', 'syslog');

        static::assertFalse($checker->passes());

        $this->app['config']->set('logging.default', 'daily');

        static::assertTrue($checker->passes());
    }

    /* -----------------------------------------------------------------
     |  Other Methods
     | -----------------------------------------------------------------
     */

    private function makeTemporaryLogDirectory(string $contents): Filesystem
    {
        $this->temporaryDirectory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'log-viewer-checker-'.bin2hex(random_bytes(8));

        $this->app['files']->makeDirectory($this->temporaryDirectory);
        file_put_contents($this->temporaryDirectory.DIRECTORY_SEPARATOR.'laravel-2015-01-01.log', $contents);

        return new Filesystem($this->app['files'], $this->temporaryDirectory);
    }
}
