<?php

declare(strict_types=1);

namespace Arcanedev\LogViewer\Tests\Entities;

use Arcanedev\LogViewer\Entities\LogEntryCollection;
use Arcanedev\LogViewer\Tests\TestCase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;

/**
 * Class     LogEntryCollectionTest
 *
 * @author   ARCANEDEV <arcanedev.maroc@gmail.com>
 */
class LogEntryCollectionTest extends TestCase
{
    /* -----------------------------------------------------------------
     |  Properties
     | -----------------------------------------------------------------
     */

    /** @var  \Arcanedev\LogViewer\Entities\LogEntryCollection */
    private $entries;

    /* -----------------------------------------------------------------
     |  Main Methods
     | -----------------------------------------------------------------
     */

    protected function setUp(): void
    {
        parent::setUp();

        $this->entries = new LogEntryCollection;
    }

    protected function tearDown(): void
    {
        unset($this->entries);

        parent::tearDown();
    }

    /* -----------------------------------------------------------------
     |  Tests
     | -----------------------------------------------------------------
     */

    #[Test]
    public function it_can_be_instantiated(): void
    {
        static::assertInstanceOf(LogEntryCollection::class, $this->entries);
        static::assertCount(0, $this->entries);
        static::assertSame(0, $this->entries->count());
    }

    #[Test]
    public function it_can_load_raw_entries(): void
    {
        foreach ($this->getDates() as $date) {
            $entries = $this->getEntries($date);

            static::assertLogEntries($date, $entries);
            static::assertCount(8, $entries);
            static::assertSame(8, $entries->count());
        }
    }

    #[Test]
    public function it_can_get_entries_by_level(): void
    {
        foreach ($this->getDates() as $date) {
            $this->entries = $this->getEntries($date);

            foreach (self::$logLevels as $level) {
                $entry = $this->entries->filterByLevel($level);

                static::assertLogEntries($date, $entry);
            }
        }
    }

    #[Test]
    public function it_can_get_stats(): void
    {
        foreach ($this->getDates() as $date) {
            $this->entries = $this->getEntries($date);

            $stats = $this->entries->stats();

            foreach ($stats as $level => $count) {
                static::assertSame(($level === 'all') ? 8 : 1, $count);
            }
        }
    }

    #[Test]
    public function it_can_get_tree(): void
    {
        foreach ($this->getDates() as $date) {
            $this->entries = $this->getEntries($date);

            $tree = $this->entries->tree();

            static::assertCount(9, $tree);

            foreach ($tree as $level => $item) {
                static::assertArrayHasKey('name', $item);
                static::assertArrayHasKey('count', $item);

                static::assertEquals($level, $item['name']);
                static::assertSame(($level === 'all') ? 8 : 1, $item['count']);
            }
        }
    }

    #[Test]
    public function it_ignores_an_invalid_page_parameter_when_paginating(): void
    {
        foreach (['abc', ['1']] as $page) {
            $this->app->instance('request', Request::create('/logs/2015-01-01', 'GET', ['page' => $page]));

            $paginated = $this->getEntries('2015-01-01')->paginate();

            static::assertSame(1, $paginated->currentPage());
            static::assertCount(8, $paginated->items());
        }
    }

    #[Test]
    public function it_parses_raw_entries_only_once_across_collection_operations(): void
    {
        CountingLogEntryCollection::$parseCalls = 0;
        $this->app->instance('request', Request::create('/logs/2015-01-01', 'GET'));
        $entries = CountingLogEntryCollection::load($this->getLogContent('2015-01-01'));

        static::assertSame(8, $entries->paginate(3)->total());
        static::assertSame(8, $entries->count());
        static::assertSame(8, $entries->stats()['all']);
        static::assertSame(1, $entries->filterByLevel('error')->count());
        static::assertSame(8, $entries->tree()['all']['count']);
        static::assertSame(1, CountingLogEntryCollection::$parseCalls);
    }

    /* -----------------------------------------------------------------
     |  Other Methods
     | -----------------------------------------------------------------
     */

    /**
     * Get log entries
     *
     * @param  string  $date
     *
     * @return \Arcanedev\LogViewer\Entities\LogEntryCollection
     */
    private function getEntries($date)
    {
        return (new LogEntryCollection)->load(
            $this->getLogContent($date)
        );
    }
}

class CountingLogEntryCollection extends LogEntryCollection
{
    public static int $parseCalls = 0;

    protected static function parseEntries($raw): array
    {
        static::$parseCalls++;

        return parent::parseEntries($raw);
    }
}
