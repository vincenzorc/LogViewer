<?php

declare(strict_types=1);

namespace Arcanedev\LogViewer\Utilities;

use Arcanedev\LogViewer\Contracts\Utilities\Filesystem as FilesystemContract;
use Arcanedev\LogViewer\Exceptions\FilesystemException;
use Arcanedev\LogViewer\Helpers\LogParser;
use Exception;
use Illuminate\Filesystem\Filesystem as IlluminateFilesystem;
use RuntimeException;
use SplFileObject;

/**
 * Class     Filesystem
 *
 * @author   ARCANEDEV <arcanedev.maroc@gmail.com>
 */
class Filesystem implements FilesystemContract
{
    /* -----------------------------------------------------------------
     |  Properties
     | -----------------------------------------------------------------
     */

    /**
     * The filesystem instance.
     *
     * @var \Illuminate\Filesystem\Filesystem
     */
    protected $filesystem;

    /**
     * The base storage path.
     *
     * @var string
     */
    protected $storagePath;

    /**
     * The log files prefix pattern.
     *
     * @var string
     */
    protected $prefixPattern;

    /**
     * The log files date pattern.
     *
     * @var string
     */
    protected $datePattern;

    /**
     * The log files extension.
     *
     * @var string
     */
    protected $extension;

    /**
     * The single log file name, or null when single log support is disabled.
     */
    protected ?string $singleFilename = null;

    /**
     * The day index of the single log file: [date => [[start, end], ...]] byte ranges.
     */
    private array $singleIndex = [];

    /**
     * The day ranges of the single log file resolved on demand.
     *
     * @var array<string, array<int, array{0: int, 1: int}>>
     */
    private array $singleDateRanges = [];

    /**
     * The path, size and modification time the single log index was built from.
     */
    private ?string $singleIndexSignature = null;

    /**
     * Whether the full single log index has been built for the current signature.
     */
    private bool $singleIndexComplete = false;

    /* -----------------------------------------------------------------
     |  Constructor
     | -----------------------------------------------------------------
     */

    /**
     * Filesystem constructor.
     *
     * @param  \Illuminate\Filesystem\Filesystem  $files
     * @param  string                             $storagePath
     */
    public function __construct(IlluminateFilesystem $files, $storagePath)
    {
        $this->filesystem  = $files;
        $this->setPath($storagePath);
        $this->setPattern();
    }

    /* -----------------------------------------------------------------
     |  Getters & Setters
     | -----------------------------------------------------------------
     */

    /**
     * Get the files instance.
     *
     * @return \Illuminate\Filesystem\Filesystem
     */
    public function getInstance()
    {
        return $this->filesystem;
    }

    /**
     * Set the log storage path.
     *
     * @param  string  $storagePath
     *
     * @return $this
     */
    public function setPath($storagePath)
    {
        $this->storagePath = $storagePath;

        return $this;
    }

    /**
     * Get the log pattern.
     *
     * @return string
     */
    public function getPattern(): string
    {
        return $this->prefixPattern.$this->datePattern.$this->extension;
    }

    /**
     * Set the log pattern.
     *
     * @param  string  $date
     * @param  string  $prefix
     * @param  string  $extension
     *
     * @return $this
     */
    public function setPattern(
        $prefix    = self::PATTERN_PREFIX,
        $date      = self::PATTERN_DATE,
        $extension = self::PATTERN_EXTENSION
    ) {
        $this->setPrefixPattern($prefix);
        $this->setDatePattern($date);
        $this->setExtension($extension);

        return $this;
    }

    /**
     * Set the log date pattern.
     *
     * @param  string  $datePattern
     *
     * @return $this
     */
    public function setDatePattern($datePattern)
    {
        $this->datePattern = $datePattern;

        return $this;
    }

    /**
     * Set the log prefix pattern.
     *
     * @param  string  $prefixPattern
     *
     * @return $this
     */
    public function setPrefixPattern($prefixPattern)
    {
        $this->prefixPattern = $prefixPattern;

        return $this;
    }

    /**
     * Set the log extension.
     *
     * @param  string  $extension
     *
     * @return $this
     */
    public function setExtension($extension)
    {
        $this->extension = $extension;

        return $this;
    }

    /**
     * Set the single log file name (inside the storage path), or null to disable single log support.
     *
     * @return $this
     */
    public function setSingleFilename(?string $filename)
    {
        $this->singleFilename = $filename;

        return $this;
    }

    /* -----------------------------------------------------------------
     |  Main Methods
     | -----------------------------------------------------------------
     */

    /**
     * Get all log files.
     *
     * @return array
     */
    public function all()
    {
        return $this->getFiles('*'.$this->extension);
    }

    /**
     * Get all valid log files.
     *
     * @return array
     */
    public function logs()
    {
        return $this->getFiles($this->getPattern());
    }

    /**
     * List the log files (Only dates).
     *
     * @param  bool  $withPaths
     *
     * @return array
     */
    public function dates($withPaths = false)
    {
        $files = array_reverse($this->logs());
        $dates = $this->extractDates($files);
        $paths = array_combine($dates, $files); // [date => file]

        $singleDates = array_diff(array_keys($this->singleIndex()), $dates);

        if ( ! empty($singleDates)) {
            $paths += array_fill_keys($singleDates, $this->singleLogPath());
            krsort($paths, SORT_STRING);
            $dates = array_keys($paths);
        }

        return $withPaths ? $paths : $dates;
    }

    /**
     * Read the log.
     *
     * @param  string  $date
     *
     * @return string
     *
     * @throws \Arcanedev\LogViewer\Exceptions\FilesystemException
     */
    public function read($date)
    {
        $date = (string) $date;

        if ( ! $this->hasDailyLog($date)) {
            $ranges = $this->singleRanges($date);

            if ( ! empty($ranges)) {
                return $this->readSingleLog($ranges);
            }
        }

        try {
            $log = $this->filesystem->get(
                $this->getLogPath($date)
            );
        }
        catch (Exception $e) {
            throw new FilesystemException($e->getMessage());
        }

        return $log;
    }

    /**
     * Delete the log.
     *
     * @param  string  $date
     *
     * @return bool
     *
     * @throws \Arcanedev\LogViewer\Exceptions\FilesystemException
     */
    public function delete(string $date)
    {
        $path = $this->getLogPath($date);

        throw_unless($this->filesystem->delete($path), FilesystemException::cannotDeleteLog());

        return true;
    }

    /**
     * Clear the log files.
     *
     * @return bool
     */
    public function clear()
    {
        return $this->filesystem->delete($this->logs());
    }

    /**
     * Get the log file path.
     *
     * @param  string  $date
     *
     * @return string
     */
    public function path($date)
    {
        return $this->getLogPath($date);
    }

    /**
     * Get the path of the log file for the date, including single log dates.
     *
     * @param  string  $date
     *
     * @return string|null
     */
    public function findLogPath($date): ?string
    {
        $date = (string) $date;

        if ($this->hasDailyLog($date)) {
            $path = realpath($this->dailyLogPath($date));

            return $path === false ? null : $path;
        }

        return empty($this->singleRanges($date)) ? null : $this->singleLogPath();
    }

    /**
     * Check whether a filename matches the log pattern.
     *
     * @param  string  $filename
     * @param  string  $pattern
     *
     * @return bool
     */
    public static function matchesLogPattern(string $filename, string $pattern): bool
    {
        return fnmatch($pattern, $filename);
    }

    /* -----------------------------------------------------------------
     |  Other Methods
     | -----------------------------------------------------------------
     */

    /**
     * Get all files.
     *
     * @param  string  $pattern
     *
     * @return array
     */
    private function getFiles($pattern)
    {
        $files = $this->filesystem->glob(
            $this->storagePath.DIRECTORY_SEPARATOR.$pattern, defined('GLOB_BRACE') ? GLOB_BRACE : 0
        );

        return array_filter(array_map('realpath', $files));
    }

    /**
     * Get the log file path.
     *
     * @param  string  $date
     *
     * @return string
     *
     * @throws \Arcanedev\LogViewer\Exceptions\FilesystemException
     */
    private function getLogPath(string $date)
    {
        $path = $this->dailyLogPath($date);

        if ( ! $this->hasDailyLog($date)) {
            throw FilesystemException::invalidPath($path);
        }

        return realpath($path);
    }

    /**
     * Get the daily log file path of a date, whether it exists or not.
     */
    private function dailyLogPath(string $date): string
    {
        return $this->storagePath.DIRECTORY_SEPARATOR.$this->prefixPattern.$date.$this->extension;
    }

    /**
     * Check that a daily log file exists for the date.
     */
    private function hasDailyLog(string $date): bool
    {
        return $this->isFileNameSegment($date) && $this->filesystem->exists($this->dailyLogPath($date));
    }

    /**
     * Get the single log file path, or null when it is disabled or missing.
     */
    private function singleLogPath(): ?string
    {
        if ($this->singleFilename === null) {
            return null;
        }

        $path = $this->storagePath.DIRECTORY_SEPARATOR.$this->singleFilename;

        if ( ! is_file($path)) {
            return null;
        }

        $realPath = realpath($path);

        return $realPath === false ? null : $realPath;
    }

    /**
     * Get the day index of the single log file, rebuilt when the file changes.
     *
     * @return array<string, array<int, array{0: int, 1: int}>>
     *
     * @throws \Arcanedev\LogViewer\Exceptions\FilesystemException
     */
    private function singleIndex(): array
    {
        $path = $this->singleLogPath();

        if ($path === null) {
            return [];
        }

        $this->syncSingleIndex($path);

        if ( ! $this->singleIndexComplete) {
            $this->singleIndex         = $this->buildSingleIndex($path);
            $this->singleIndexComplete = true;
        }

        return $this->singleIndex;
    }

    /**
     * Get the byte ranges of a date from the single log file, indexing only that date on demand.
     *
     * @return array<int, array{0: int, 1: int}>
     *
     * @throws \Arcanedev\LogViewer\Exceptions\FilesystemException
     */
    private function singleRanges(string $date): array
    {
        if ( ! $this->isFileNameSegment($date) || ! preg_match('/^'.LogParser::REGEX_DATE_PATTERN.'$/', $date)) {
            return [];
        }

        $path = $this->singleLogPath();

        if ($path === null) {
            return [];
        }

        $this->syncSingleIndex($path);

        if ($this->singleIndexComplete) {
            return $this->singleIndex[$date] ?? [];
        }

        if ( ! array_key_exists($date, $this->singleDateRanges)) {
            $index = $this->buildSingleIndex($path, $date);
            $this->singleDateRanges[$date] = $index[$date] ?? [];
        }

        return $this->singleDateRanges[$date];
    }

    /**
     * Reset the single log caches when the file path, size or modification time changes.
     */
    private function syncSingleIndex(string $path): void
    {
        clearstatcache(true, $path);

        $signature = $path.'|'.filesize($path).'|'.filemtime($path);

        if ($signature === $this->singleIndexSignature) {
            return;
        }

        $this->singleIndex          = [];
        $this->singleDateRanges     = [];
        $this->singleIndexComplete  = false;
        $this->singleIndexSignature = $signature;
    }

    /**
     * Index the single log file by day in one streamed pass; text before the first entry is ignored.
     *
     * @param  string       $path
     * @param  string|null  $onlyDate
     *
     * @return array<string, array<int, array{0: int, 1: int}>>
     *
     * @throws \Arcanedev\LogViewer\Exceptions\FilesystemException
     */
    private function buildSingleIndex(string $path, ?string $onlyDate = null): array
    {
        $pattern = '/^\[('.LogParser::REGEX_DATE_PATTERN.') '.LogParser::REGEX_TIME_PATTERN.'\]/';
        $index   = [];
        $date    = null;
        $offset  = 0;

        try {
            $file = new SplFileObject($path, 'rb');

            while ( ! $file->eof()) {
                $line   = $file->fgets();
                $length = strlen($line);

                if (str_starts_with($line, '[') && preg_match($pattern, $line, $matches)) {
                    $date = $matches[1];
                }

                if ($date !== null && $length > 0 && ($onlyDate === null || $date === $onlyDate)) {
                    $lastRange = isset($index[$date]) ? array_key_last($index[$date]) : null;

                    if ($lastRange !== null && $index[$date][$lastRange][1] === $offset) {
                        $index[$date][$lastRange][1] += $length;
                    }
                    else {
                        $index[$date][] = [$offset, $offset + $length];
                    }
                }

                $offset += $length;
            }
        }
        catch (RuntimeException $e) {
            throw new FilesystemException($e->getMessage());
        }

        return $index;
    }

    /**
     * Read the entries of a date from the single log file.
     *
     * @param  array<int, array{0: int, 1: int}>  $ranges
     *
     * @throws \Arcanedev\LogViewer\Exceptions\FilesystemException
     */
    private function readSingleLog(array $ranges): string
    {
        $path    = $this->singleLogPath();
        $content = '';

        if ($path === null) {
            throw FilesystemException::invalidPath($this->storagePath.DIRECTORY_SEPARATOR.$this->singleFilename);
        }

        try {
            $file = new SplFileObject($path, 'rb');

            foreach ($ranges as [$start, $end]) {
                $file->fseek($start);
                $chunk = $file->fread($end - $start);

                if ($chunk === false) {
                    throw new FilesystemException("Unable to read the log file at : $path");
                }

                $content .= $chunk;
            }
        }
        catch (RuntimeException $e) {
            throw new FilesystemException($e->getMessage());
        }

        return $content;
    }

    /**
     * Check that the date cannot escape the logs directory (no path separators or null bytes).
     *
     * @param  string  $date
     *
     * @return bool
     */
    private function isFileNameSegment(string $date): bool
    {
        return strpbrk($date, "/\\\0") === false;
    }

    /**
     * Extract dates from files.
     *
     * @param  array  $files
     *
     * @return array
     */
    private function extractDates(array $files)
    {
        return array_map(function ($file) {
            return LogParser::extractDate(basename($file));
        }, $files);
    }
}
