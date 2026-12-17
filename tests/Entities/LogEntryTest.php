<?php

declare(strict_types=1);

namespace Arcanedev\LogViewer\Tests\Entities;

use Arcanedev\LogViewer\Entities\LogEntry;
use Arcanedev\LogViewer\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class     LogEntryTest
 *
 * @author   ARCANEDEV <arcanedev.maroc@gmail.com>
 */
class LogEntryTest extends TestCase
{
    /* -----------------------------------------------------------------
     |  Properties
     | -----------------------------------------------------------------
     */

    /** @var  \Arcanedev\LogViewer\Entities\LogEntry */
    private $entry;

    /* -----------------------------------------------------------------
     |  Main Methods
     | -----------------------------------------------------------------
     */

    protected function setUp(): void
    {
        parent::setUp();

        $this->entry = $this->getRandomLogEntry('2015-01-01');
    }

    protected function tearDown(): void
    {
        unset($this->entry);

        parent::tearDown();
    }

    /* -----------------------------------------------------------------
     |  Tests
     | -----------------------------------------------------------------
     */

    #[Test]
    public function it_can_be_instantiated(): void
    {
        static::assertInstanceOf(LogEntry::class, $this->entry);
        static::assertLogEntry('2015-01-01', $this->entry);
        static::assertFalse($this->entry->hasContext());
    }

    #[Test]
    public function it_can_convert_to_json(): void
    {
        static::assertJsonObject($this->entry);
    }

    #[Test]
    public function it_can_check_if_same_level(): void
    {
        $level = $this->entry->level;

        static::assertTrue($this->entry->isSameLevel($level));
    }

    #[Test]
    public function it_can_get_stack(): void
    {
        static::assertNotSame($this->entry->stack, $this->entry->stack());
    }

    #[Test]
    public function it_can_extract_context(): void
    {
        $entry = new LogEntry(
            'SUCCESS',
            '[2020-01-09 10:27:00] production.SUCCESS: New user registered {"id":1,"name":"John DOE"}'
        );

        static::assertTrue($entry->hasContext());
        static::assertSame('New user registered', $entry->header);

        $expected = ['id' => 1, 'name' => 'John DOE'];

        static::assertEquals($expected, $entry->context);
        static::assertSame(
            json_encode($expected, JSON_PRETTY_PRINT),
            $entry->context()
        );
    }

    #[Test]
    public function it_extracts_the_env_from_channel_names_with_symbols(): void
    {
        $entry = new LogEntry(
            'error',
            '[2020-01-01 10:00:00] daily_single.ERROR: Message.',
            "\n"
        );

        static::assertSame('daily_single', $entry->env);
        static::assertSame('Message.', $entry->header);

        $entry = new LogEntry(
            'warning',
            '[2020-01-01 10:00:00] my-channel2.WARNING: Message.',
            "\n"
        );

        static::assertSame('my-channel2', $entry->env);
        static::assertSame('Message.', $entry->header);
    }

    #[Test]
    public function it_removes_only_the_channel_prefix_from_the_header(): void
    {
        $entry = new LogEntry(
            'error',
            '[2020-01-01 10:00:00] local.ERROR: Repeat local.ERROR: inside.',
            "\n"
        );

        static::assertSame('Repeat local.ERROR: inside.', $entry->header);
    }

    #[Test]
    public function it_removes_only_the_leading_date_from_the_header(): void
    {
        $entry = new LogEntry(
            'error',
            '[2020-01-01 10:00:00] local.ERROR: Failed at [2020-01-02 11:00:00].',
            "\n"
        );

        static::assertSame('Failed at [2020-01-02 11:00:00].', $entry->header);
    }

    #[Test]
    public function it_detects_an_empty_stack(): void
    {
        $entry = new LogEntry(
            'error',
            '[2020-01-01 10:00:00] local.ERROR: Message.',
            ''
        );

        static::assertFalse($entry->hasStack());

        $entry->stack = " \n";

        static::assertFalse($entry->hasStack());

        $entry->stack = "\n#0 trace";

        static::assertTrue($entry->hasStack());
    }

    #[Test]
    public function it_encodes_a_context_with_invalid_utf8_characters(): void
    {
        $entry = new LogEntry('error', '[2020-01-01 10:00:00] local.ERROR: Message.');
        $entry->context = ['invalid' => "\xB1"];

        $context = $entry->context();

        static::assertIsString($context);
        static::assertNotFalse(json_decode($context, true));
    }
}
