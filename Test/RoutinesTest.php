<?php
namespace Kanboard\Plugin\Cadence\Test;

use DateTimeImmutable;
use JsonRPC\Exception\AccessDeniedException;
use JsonRPC\Server;
use Kanboard\Core\Plugin\SchemaHandler;
use Kanboard\Plugin\Cadence\Api\Procedure;
use Kanboard\Plugin\Cadence\Model\Routines;
use Kanboard\Plugin\Cadence\Plugin;
use KanboardTests\units\Base;

class RoutinesTest extends Base
{
    private Routines $r;
    private int $id;

    protected function setUp(): void
    {
        parent::setUp();
        $this->container['api'] = new class extends Server {
            public bool $global = false;
            public function getUsername(): string { return $this->global ? 'jsonrpc' : 'artist'; }
        };
        (new Plugin($this->container))->initialize();
        (new SchemaHandler($this->container))->loadSchema('Cadence');
        $this->loginAsOwner('artist');
        $this->r = $this->container['cadenceRoutines'];
        self::assertTrue($this->r->save(0, ' Sketch ', 3));
        $this->id = $this->r->all()[0]['id'];
    }

    private function loginAsOwner(string $name): void
    {
        $users = $this->container['userModel'];
        $id = $users->create(['username' => $name, 'timezone' => 'America/New_York']);
        $this->container['userSession']->initialize($users->getById($id));
    }

    public function testLocalWeekAndIdempotence(): void
    {
        $sun = $this->r->today(new DateTimeImmutable('2026-03-09T03:59:59Z'));
        $mon = $this->r->today(new DateTimeImmutable('2026-03-09T04:00:00Z'));
        self::assertSame('2026-03-08', $sun);
        self::assertSame('2026-03-09', $mon);
        foreach ([true, true] as $state) {
            self::assertTrue($this->r->mark($this->id, $sun, $state, $sun));
        }
        self::assertSame(1, $this->r->all($sun)[0]['count']);
        self::assertFalse($this->r->mark($this->id, $sun, false, $mon));
        self::assertSame(0, $this->r->all($mon)[0]['count']);
        self::assertTrue($this->r->mark($this->id, $mon, true, $mon));
        self::assertSame([$sun, $mon], $this->r->all($mon)[0]['dates']);
        foreach ([false, false] as $state) {
            self::assertTrue($this->r->mark($this->id, $mon, $state, $mon));
        }
        self::assertSame([$sun], $this->r->all($mon)[0]['dates']);
    }

    public function testEditAndArchive(): void
    {
        foreach ([0, 8] as $target) {
            self::assertFalse($this->r->save(0, 'Walk', $target));
        }
        self::assertFalse($this->r->save(0, ' ', 1));
        self::assertFalse($this->r->save(0, str_repeat('x', 81), 1));
        self::assertTrue($this->r->save($this->id, 'Walk', 7));
        self::assertSame($this->r->today(), $this->r->all()[0]['created_day']);
        self::assertTrue($this->r->mark($this->id, $this->r->today(), true));
        self::assertTrue($this->r->archive($this->id, true));
        self::assertFalse($this->r->mark($this->id, $this->r->today(), false));
        self::assertSame([], (new Procedure($this->container))->getMyRoutines());
        self::assertTrue($this->r->archive($this->id, false));
        self::assertSame(7, $this->r->all()[0]['target']);
        self::assertTrue($this->r->all()[0]['done']);
    }

    public function testPrivateReadAndWrite(): void
    {
        $api = new Procedure($this->container);
        self::assertSame([['id' => $this->id, 'name' => 'Sketch', 'target' => 3, 'count' => 0,
            'done' => false, 'today' => $this->r->today()]], $api->getMyRoutines());
        $this->loginAsOwner('reader');
        self::assertSame([], $api->getMyRoutines());
        self::assertFalse($this->r->save($this->id, 'Walk', 1));
        self::assertFalse($this->r->mark($this->id, $this->r->today(), true));
        self::assertFalse($this->r->archive($this->id, true));
        $this->container['api']->global = true;
        $this->expectException(AccessDeniedException::class);
        $api->getMyRoutines();
    }
}
