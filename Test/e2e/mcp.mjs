// The Cadence tools against its page. Started by mcp.sh.
import assert from 'node:assert/strict';
import {call, checkTools, denied, web} from './mcp-client.mjs';

const read = (as, args) => call(as, 'cadence_read', 'list', args);
const write = (as, action, args) => call(as, 'cadence_write', action, args);
await checkTools('cadence', 'create', {name: 'Stretch', target: 3});

const {item: {id: routine_id}} = await write('member', 'create', {name: 'Stretch & breathe', target: 3});
const open = await web('member');
const page = () => open({controller: 'CadenceController', action: 'index', plugin: 'Cadence'});
assert.match(await page(), /Stretch & breathe 0 of 3 days this week/);
assert.equal((await write('member', 'check_in', {routine_id})).item.count, 1);
assert.equal((await write('member', 'check_in', {routine_id})).item.count, 1);
assert.match(await page(), /1 of 1 checked in today .*1 of 3 days this week/);
const list = await read('reader');
assert.deepEqual([list.account, list.zone, list.items.length, list.items[0].done, list.items[0].dates], ['member', 'America/New_York', 1, true, [list.today]]);
assert.equal((await write('member', 'undo_check_in', {routine_id})).item.done, false);
await write('member', 'update', {routine_id, target: 5});
assert.match(await page(), /Stretch & breathe 0 of 5 days this week/);
console.log('PASS create, check in twice, undo and update show on the page');

await write('member', 'archive', {routine_id});
assert.deepEqual((await read('reader')).items, []);
assert.equal((await read('reader', {archived: true})).items[0].name, 'Stretch & breathe');
assert.equal((await write('member', 'check_in', {routine_id})).error, 'Restore the routine first.');
await write('member', 'restore', {routine_id});
assert.equal((await read('reader')).items.length, 1);
console.log('PASS archive, a refused check-in and restore');

for (const as of ['stranger', 'boss']) {
    for (const action of ['update', 'check_in', 'undo_check_in', 'archive', 'restore']) {
        assert.deepEqual(await write(as, action, {routine_id}), denied, as + ' ' + action);
    }
    assert.deepEqual((await read(as)).items, []);
}
for (const args of [{name: ' ', target: 3}, {name: 'Walk', target: 8}, {name: 'x'.repeat(81), target: 1}]) {
    assert.ok((await write('member', 'create', args)).error, JSON.stringify(args));
}
assert.ok((await read('member', {limit: 51})).error);
assert.equal((await read('member')).items.length, 1);
console.log('PASS a stranger and an app admin are denied, bad values are refused');
