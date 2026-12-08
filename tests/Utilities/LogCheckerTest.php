<?php

declare(strict_types=1);

namespace Arcanedev\LogViewer\Tests\Utilities;

use Arcanedev\LogViewer\Tests\TestCase;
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
}
