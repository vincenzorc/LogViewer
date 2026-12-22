<?php

declare(strict_types=1);

namespace Arcanedev\LogViewer\Tests\Commands;

use Arcanedev\LogViewer\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class     CheckCommandTest
 *
 * @author   ARCANEDEV <arcanedev.maroc@gmail.com>
 */
class CheckCommandTest extends TestCase
{
    /* -----------------------------------------------------------------
     |  Tests
     | -----------------------------------------------------------------
     */

    #[Test]
    public function it_can_check(): void
    {
        $this->useValidLogs();

        $this->artisan('log-viewer:check')
             ->assertExitCode(0);
    }

    #[Test]
    public function it_displays_a_valid_utf8_copyright_notice(): void
    {
        $this->useValidLogs();

        $this->artisan('log-viewer:check')
             ->expectsOutputToContain('Created by ARCANEDEV©')
             ->assertExitCode(0);
    }

    #[Test]
    public function it_fails_when_the_checker_fails(): void
    {
        $this->app['config']->set('log-viewer.storage-path', static::fixturePath('logs'));

        $this->artisan('log-viewer:check')
             ->assertExitCode(1);
    }

    private function useValidLogs(): void
    {
        $this->app['config']->set('log-viewer.storage-path', static::fixturePath('custom-path-logs'));
    }
}
