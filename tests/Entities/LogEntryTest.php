<?php

declare(strict_types=1);

namespace Arcanedev\LogViewer\Tests\Entities;

use Arcanedev\LogViewer\Entities\LogEntry;
use Arcanedev\LogViewer\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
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
    public function it_extracts_context_with_braces_and_escaped_quotes_inside_strings(): void
    {
        $entry = new LogEntry(
            'error',
            '[2020-01-09 10:27:00] production.ERROR: Failed {"message":"unexpected } and \"quote\"","nested":{"value":"{braces}"},"count":2}'
        );

        static::assertTrue($entry->hasContext());
        static::assertSame('Failed', $entry->header);
        static::assertSame([
            'message' => 'unexpected } and "quote"',
            'nested'  => ['value' => '{braces}'],
            'count'   => 2,
        ], $entry->context);
    }

    #[Test]
    public function it_keeps_invalid_json_context_in_the_header(): void
    {
        $entry = new LogEntry(
            'error',
            '[2020-01-09 10:27:00] production.ERROR: Broken {"id":}'
        );

        static::assertFalse($entry->hasContext());
        static::assertSame('Broken {"id":}', $entry->header);
    }

    #[Test]
    public function it_keeps_unicode_in_the_encoded_context(): void
    {
        $entry = new LogEntry(
            'error',
            '[2020-01-09 10:27:00] production.ERROR: New user {"name":"niño"}'
        );

        static::assertSame('New user', $entry->header);
        static::assertSame(
            json_encode(['name' => 'niño'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            $entry->context()
        );
        static::assertStringNotContainsString("\\u00f1", $entry->context());
    }

    #[Test]
    public function it_accepts_a_valid_leap_day_datetime(): void
    {
        $entry = new LogEntry(
            'info',
            '[2024-02-29 10:00:00] production.INFO: Leap day.'
        );

        static::assertSame('2024-02-29 10:00:00', $entry->datetime->format('Y-m-d H:i:s'));
    }

    #[Test]
    #[DataProvider('provideInvalidDatetimes')]
    public function it_rejects_invalid_datetimes_instead_of_normalizing(string $datetime): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Invalid log datetime [{$datetime}].");

        new LogEntry('error', "[{$datetime}] production.ERROR: Message.");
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

    public static function provideInvalidDatetimes(): array
    {
        return [
            'out of range day'    => ['2024-02-30 10:00:00'],
            'non leap year'       => ['2023-02-29 10:00:00'],
            'out of range month'  => ['2024-13-01 10:00:00'],
            'out of range hour'   => ['2024-01-01 24:00:00'],
            'out of range minute' => ['2024-01-01 10:60:00'],
            'out of range second' => ['2024-01-01 10:00:60'],
        ];
    }
}
