<?php

declare(strict_types=1);

namespace Arcanedev\LogViewer\Tests\Helpers;

use Arcanedev\LogViewer\Helpers\LogParser;
use Arcanedev\LogViewer\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class LogParserTest extends TestCase
{
    /* -----------------------------------------------------------------
     |  Tests
     | -----------------------------------------------------------------
     */

    #[Test]
    public function it_ignores_text_before_the_first_entry(): void
    {
        $entries = LogParser::parse(
            "PREAMBLE LINE\n"
            ."[2015-01-01 10:00:00] local.INFO: First.\nFirst stack\n"
            ."[2015-01-01 10:01:00] local.ERROR: Second.\nSecond stack\n"
        );

        static::assertCount(2, $entries);

        static::assertSame('error', $entries[0]['level']);
        static::assertSame('[2015-01-01 10:01:00] local.ERROR: Second.', $entries[0]['header']);
        static::assertSame("\nSecond stack\n", $entries[0]['stack']);

        static::assertSame('info', $entries[1]['level']);
        static::assertSame('[2015-01-01 10:00:00] local.INFO: First.', $entries[1]['header']);
        static::assertSame("\nFirst stack\n", $entries[1]['stack']);
    }

    #[Test]
    public function it_does_not_treat_a_timestamp_inside_a_stack_as_a_new_entry(): void
    {
        $entries = LogParser::parse(
            "[2020-01-01 10:00:00] local.ERROR: Outer error.\n"
            ."#0 trace line [2020-01-01 11:00:00] embedded\n"
            ."#1 more trace\n"
        );

        static::assertCount(1, $entries);
        static::assertSame('error', $entries[0]['level']);
        static::assertSame(
            "\n#0 trace line [2020-01-01 11:00:00] embedded\n#1 more trace\n",
            $entries[0]['stack']
        );
    }

    #[Test]
    public function it_detects_only_the_level_from_the_header_prefix(): void
    {
        $entries = LogParser::parse(
            "[2020-01-01 10:00:00] local.ERROR: Message with .INFO: inline.\n"
        );

        static::assertCount(1, $entries);
        static::assertSame('error', $entries[0]['level']);
        static::assertSame(
            '[2020-01-01 10:00:00] local.ERROR: Message with .INFO: inline.',
            $entries[0]['header']
        );
    }

    #[Test]
    public function it_ignores_headers_with_invalid_dates(): void
    {
        $entries = LogParser::parse(
            "[2024-02-30 10:00:00] local.ERROR: Invalid leap day.\n"
            ."[2024-02-29 10:00:00] local.INFO: Valid leap day.\n"
            ."Stack line.\n"
            ."[2024-13-01 10:00:00] local.ERROR: Invalid month.\n"
        );

        static::assertCount(1, $entries);
        static::assertSame('info', $entries[0]['level']);
        static::assertSame('[2024-02-29 10:00:00] local.INFO: Valid leap day.', $entries[0]['header']);
        static::assertSame(
            "\nStack line.\n[2024-13-01 10:00:00] local.ERROR: Invalid month.\n",
            $entries[0]['stack']
        );
    }
}
