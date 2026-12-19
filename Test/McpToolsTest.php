<?php
namespace Kanboard\Plugin\Cadence\Test;

require_once __DIR__.'/McpTestCase.php';

use DateTimeImmutable;

final class McpToolsTest extends McpTestCase
{
    private int $id;

    protected function setUp(): void
    {
        parent::setUp();
        $this->signIn('owner', 'America/New_York');
        $this->id = $this->call('createRoutine', ['name' => ' Stretch ', 'target' => 3])['item']['id'];
    }

    private function names(array $args = []): array
    {
        return array_column($this->call('listRoutines', $args)['items'], 'name');
    }

    /** Catches: a create that names another row, an untrimmed name or a missing field. */
    public function testCreateReturnsTheNewRoutine(): void
    {
        $this->call('createRoutine', ['name' => 'Read', 'target' => 1]);
        $result = $this->call('createRoutine', ['name' => 'Walk', 'target' => 7]);
        $today = $this->container['cadenceRoutines']->today();
        self::assertSame(['item' => ['id' => $this->id + 2, 'name' => 'Walk', 'target' => 7, 'created_day' => $today,
            'archived' => false, 'count' => 0, 'done' => false, 'dates' => []], 'today' => $today], $result);
        self::assertSame(['Stretch', 'Read', 'Walk'], $this->names());
    }

    /** Catches: a list without its account, day or zone, or one that mixes archived and active. */
    public function testListSaysWhoseItIsAndSplitsArchived(): void
    {
        $this->call('checkIn', ['routine_id' => $this->id]);
        $today = $this->container['cadenceRoutines']->today();
        $list = $this->call('listRoutines');
        self::assertSame(['owner', $today, 'America/New_York', null],
            [$list['account'], $list['today'], $list['zone'], $list['next_offset']]);
        self::assertSame([1, true, [$today]], [$list['items'][0]['count'], $list['items'][0]['done'], $list['items'][0]['dates']]);

        self::assertTrue($this->call('archiveRoutine', ['routine_id' => $this->id])['item']['archived']);
        self::assertSame([[], ['Stretch']], [$this->names(), $this->names(['archived' => true])]);
        self::assertFalse($this->call('restoreRoutine', ['routine_id' => $this->id])['item']['archived']);
        self::assertSame([['Stretch'], []], [$this->names(), $this->names(['archived' => true])]);
    }

    /** Catches: an update that resets what was left out, and limits that only the web form checks. */
    public function testUpdateMergesAndKeepsTheLimits(): void
    {
        self::assertSame(['Yoga', 3], array_values(array_intersect_key(
            $this->call('updateRoutine', ['routine_id' => $this->id, 'name' => 'Yoga'])['item'], ['name' => 1, 'target' => 1])));
        self::assertSame(['Yoga', 5], array_values(array_intersect_key(
            $this->call('updateRoutine', ['routine_id' => $this->id, 'target' => 5])['item'], ['name' => 1, 'target' => 1])));

        $before = $this->rows('cadence_routines');
        foreach ([['target' => 0], ['target' => 8], ['name' => ' '], ['name' => str_repeat('x', 81)]] as $bad) {
            self::assertInvalid(fn () => $this->call('updateRoutine', ['routine_id' => $this->id] + $bad), key($bad).':');
            self::assertInvalid(fn () => $this->call('createRoutine', $bad + ['name' => 'Walk', 'target' => 3]), key($bad).':');
        }
        self::assertSame($before, $this->rows('cadence_routines'));
    }

    /** Catches: a second check-in row, an undo that fails with nothing to undo, and check-ins on archived routines. */
    public function testCheckInCountsTodayOnce(): void
    {
        $args = ['routine_id' => $this->id];
        self::assertFalse($this->call('undoCheckIn', $args)['item']['done']);
        $this->call('checkIn', $args);
        $again = $this->call('checkIn', $args);
        self::assertSame([1, true], [$again['item']['count'], $again['item']['done']]);
        self::assertSame(1, $this->container['db']->table('cadence_days')->count());
        self::assertSame(0, $this->call('undoCheckIn', $args)['item']['count']);

        $this->call('archiveRoutine', $args);
        self::assertInvalid(fn () => $this->call('checkIn', $args), 'Restore the routine first');
        self::assertInvalid(fn () => $this->call('undoCheckIn', $args), 'Restore the routine first');
        self::assertSame(0, $this->container['db']->table('cadence_days')->count());
    }

    /** Catches: a check-in on the server's day. Kiritimati and Niue are never on the same date. */
    public function testTheDayFollowsTheCallersTimezone(): void
    {
        $days = [];
        foreach (['Pacific/Kiritimati', 'Pacific/Niue'] as $zone) {
            $this->signIn('owner', $zone);
            $days[] = $day = $this->call('checkIn', ['routine_id' => $this->id])['today'];
            self::assertSame((new DateTimeImmutable('now', new \DateTimeZone($zone)))->format('Y-m-d'), $day);
        }
        self::assertNotSame($days[0], $days[1]);
        self::assertSame(2, $this->container['db']->table('cadence_days')->count());
    }

    /** Catches: a lookup by id alone, or an exception for app admins. An agent account is one more such account. */
    public function testOtherAccountsAreDeniedAndSeeNothing(): void
    {
        $before = $this->rows('cadence_routines', 'cadence_days');
        foreach (['other', 'admin'] as $name) {
            $this->signIn($name);
            self::assertSame([[], []], [$this->names(), $this->names(['archived' => true])]);
            self::assertSame($name, $this->call('listRoutines')['account']);
            foreach (['updateRoutine', 'checkIn', 'undoCheckIn', 'archiveRoutine', 'restoreRoutine'] as $handler) {
                foreach ([$this->id, 99999] as $id) {
                    self::assertDenied(fn () => $this->call($handler, ['routine_id' => $id, 'name' => 'Mine', 'target' => 1]), $handler);
                }
            }
        }
        self::assertSame($before, $this->rows('cadence_routines', 'cadence_days'));
    }

    public function testListIsPagedAndWritesNothing(): void
    {
        foreach (range(2, 51) as $n) {
            $this->call('createRoutine', ['name' => "Routine $n", 'target' => 1]);
        }
        $before = $this->rows('cadence_routines', 'cadence_days');
        self::assertPagesOf51(fn (array $args) => $this->call('listRoutines', $args));
        self::assertSame($before, $this->rows('cadence_routines', 'cadence_days'));
    }
}
