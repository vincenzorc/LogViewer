<?php

declare(strict_types=1);

namespace Arcanedev\LogViewer\Helpers;

use Arcanedev\LogViewer\Utilities\LogLevels;

/**
 * Class     LogParser
 *
 * @author   ARCANEDEV <arcanedev.maroc@gmail.com>
 */
class LogParser
{
    /* -----------------------------------------------------------------
     |  Constants
     | -----------------------------------------------------------------
     */

    const REGEX_DATE_PATTERN     = '\d{4}(-\d{2}){2}';
    const REGEX_TIME_PATTERN     = '\d{2}(:\d{2}){2}';
    const REGEX_DATETIME_PATTERN = self::REGEX_DATE_PATTERN.' '.self::REGEX_TIME_PATTERN;

    /* -----------------------------------------------------------------
     |  Properties
     | -----------------------------------------------------------------
     */

    /**
     * Parsed data.
     *
     * @var array
     */
    protected static $parsed = [];

    /* -----------------------------------------------------------------
     |  Main Methods
     | -----------------------------------------------------------------
     */

    /**
     * Parse file content.
     *
     * @param  string  $raw
     *
     * @return array
     */
    public static function parse($raw)
    {
        static::$parsed = [];
        $entries        = static::parseRawData($raw);

        foreach ($entries as $entry) {
            static::populateEntries($entry['header'], $entry['stack']);
        };

        unset($entries);

        return array_reverse(static::$parsed);
    }

    /**
     * Check whether a log datetime is a valid calendar date and time.
     *
     * @param  string  $datetime
     *
     * @return bool
     */
    public static function isValidDatetime(string $datetime): bool
    {
        if ( ! preg_match('/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2}):(\d{2})$/', $datetime, $matches)) {
            return false;
        }

        return checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])
            && (int) $matches[4] < 24
            && (int) $matches[5] < 60
            && (int) $matches[6] < 60;
    }

    /* -----------------------------------------------------------------
     |  Other Methods
     | -----------------------------------------------------------------
     */

    /**
     * Extract the date.
     *
     * @param  string  $string
     *
     * @return string
     */
    public static function extractDate(string $string): string
    {
        return preg_replace('/.*('.self::REGEX_DATE_PATTERN.').*/', '$1', $string);
    }

    /**
     * Parse raw data.
     *
     * @param  string  $raw
     *
     * @return array
     */
    private static function parseRawData($raw): array
    {
        $pattern = '/^\[('.self::REGEX_DATETIME_PATTERN.')\].*/m';

        preg_match_all($pattern, $raw, $matches, PREG_OFFSET_CAPTURE);

        $positions = [];

        foreach ($matches[0] ?? [] as $index => [$heading, $offset]) {
            if ( ! self::isValidDatetime($matches[1][$index][0])) {
                continue;
            }

            $positions[] = [
                'header' => $heading,
                'start'  => $offset + strlen($heading),
                'offset' => $offset,
            ];
        }

        $entries = [];
        $count   = count($positions);

        for ($i = 0; $i < $count; $i++) {
            $start = $positions[$i]['start'];
            $end   = $i + 1 < $count ? $positions[$i + 1]['offset'] : strlen($raw);

            $entries[] = [
                'header' => $positions[$i]['header'],
                'stack'  => substr($raw, $start, $end - $start),
            ];
        }

        return $entries;
    }

    /**
     * Populate entries.
     *
     * @param  string  $heading
     * @param  string  $stack
     */
    private static function populateEntries($heading, $stack)
    {
        $level = static::extractLevel($heading);

        if ($level === null) {
            return;
        }

        static::$parsed[] = [
            'level'  => $level,
            'header' => $heading,
            'stack'  => $stack,
        ];
    }

    /**
     * Extract the log level from the header prefix, ignoring the message and stack.
     *
     * @param  string  $heading
     *
     * @return string|null
     */
    private static function extractLevel($heading)
    {
        if ( ! preg_match('/^\[[^\]]+\]\s*[^\s:]+\.([A-Z]+):/', $heading, $matches)) {
            return null;
        }

        $level = strtolower($matches[1]);

        return in_array($level, LogLevels::all(), true) ? $level : null;
    }
}
