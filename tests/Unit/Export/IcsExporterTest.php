<?php

declare(strict_types=1);

namespace Grav\Plugin\OpenCalendar\Tests\Unit\Export;

use Grav\Plugin\OpenCalendar\Export\IcsExporter;
use Grav\Plugin\OpenCalendar\Models\Event;
use PHPUnit\Framework\TestCase;

final class IcsExporterTest extends TestCase
{
    public function testExportBuildsValidVcalendar(): void
    {
        $start = new \DateTimeImmutable('2026-08-04T17:00:00+00:00');
        $end = new \DateTimeImmutable('2026-08-04T18:00:00+00:00');

        $event = new Event(
            id: 1,
            calendarId: 1,
            uid: 'meeting@example.com',
            recurrenceId: null,
            title: 'Team Meeting',
            description: 'Weekly sync',
            location: 'Room 1',
            organizer: 'mailto:lead@example.com',
            url: 'https://example.com/meet',
            status: 'CONFIRMED',
            categories: ['work', 'sync'],
            color: '#3788d8',
            attachments: [],
            startAt: $start,
            endAt: $end,
            allDay: false,
            timezone: 'UTC',
            isRecurring: false,
            rrule: null,
            contentHash: 'abc',
            calendarName: 'Team',
            calendarKey: 'team',
        );

        $ics = (new IcsExporter(calendarName: 'Export Test'))->export([$event]);

        self::assertStringContainsString('BEGIN:VCALENDAR', $ics);
        self::assertStringContainsString('BEGIN:VEVENT', $ics);
        self::assertStringContainsString('UID:team:meeting@example.com', $ics);
        self::assertStringContainsString('SUMMARY:Team Meeting', $ics);
        self::assertStringContainsString('LOCATION:Room 1', $ics);
        self::assertStringContainsString('X-WR-CALNAME:Export Test', $ics);
        self::assertStringContainsString('REFRESH-INTERVAL', $ics);
        self::assertStringContainsString('X-PUBLISHED-TTL', $ics);
        self::assertStringContainsString('END:VCALENDAR', $ics);
    }

    public function testAllDayEventsUseDateValue(): void
    {
        $event = new Event(
            id: 2,
            calendarId: 1,
            uid: 'holiday@example.com',
            recurrenceId: null,
            title: 'Holiday',
            description: null,
            location: null,
            organizer: null,
            url: null,
            status: null,
            categories: [],
            color: null,
            attachments: [],
            startAt: new \DateTimeImmutable('2026-12-25'),
            endAt: new \DateTimeImmutable('2026-12-26'),
            allDay: true,
            timezone: null,
            isRecurring: false,
            rrule: null,
            contentHash: null,
        );

        $ics = (new IcsExporter())->export([$event]);
        self::assertMatchesRegularExpression('/DTSTART;VALUE=DATE:20261225/', $ics);
        self::assertMatchesRegularExpression('/DTEND;VALUE=DATE:20261226/', $ics);
    }

    public function testSharedUidsStayDistinctPerSource(): void
    {
        $ics = (new IcsExporter())->export([
            $this->event(1, '1', 'Drill', 'fire'),
            $this->event(2, '1', 'Concert', 'music'),
        ]);

        self::assertSame(2, substr_count($ics, 'BEGIN:VEVENT'));
        self::assertStringContainsString('UID:fire:1', $ics);
        self::assertStringContainsString('UID:music:1', $ics);
    }

    public function testSameEventFromTwoSourcesIsExportedOnce(): void
    {
        $ics = (new IcsExporter())->export([
            $this->event(1, 'a@example.com', 'Drill', 'fire'),
            $this->event(2, 'a@example.com', 'Drill', 'city'),
        ]);

        self::assertSame(1, substr_count($ics, 'BEGIN:VEVENT'));
    }

    public function testExceptionFromOtherSourceSharesUidWithRetainedMaster(): void
    {
        $rid = '2026-08-11T17:00:00+00:00';
        $ics = (new IcsExporter())->export([
            // Rescheduled before the master, so it also sorts first.
            $this->event(3, 'series', 'Drill moved', 'city', $rid, '2026-08-03T17:00:00+00:00'),
            $this->event(1, 'series', 'Drill', 'fire'),
            $this->event(2, 'series', 'Drill', 'city'),
        ]);

        self::assertSame(2, substr_count($ics, 'BEGIN:VEVENT'));
        self::assertSame(2, substr_count($ics, 'UID:fire:series'));
        self::assertStringContainsString('SUMMARY:Drill moved', $ics);
    }

    private function event(
        int $id,
        string $uid,
        string $title,
        string $calendarKey,
        ?string $recurrenceId = null,
        string $start = '2026-08-04T17:00:00+00:00',
    ): Event {
        return new Event(
            id: $id,
            calendarId: $id,
            uid: $uid,
            recurrenceId: $recurrenceId,
            title: $title,
            description: null,
            location: null,
            organizer: null,
            url: null,
            status: null,
            categories: [],
            color: null,
            attachments: [],
            startAt: new \DateTimeImmutable($start),
            endAt: (new \DateTimeImmutable($start))->modify('+1 hour'),
            allDay: false,
            timezone: 'UTC',
            isRecurring: false,
            rrule: null,
            contentHash: null,
            calendarKey: $calendarKey,
        );
    }
}
