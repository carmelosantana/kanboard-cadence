<?php
namespace Kanboard\Plugin\Cadence\Model;

/** The handlers behind mcp-tools.json. A routine belongs to one account, and nobody else reaches it. */
final class McpTools extends McpBase
{
    public function handlers(): array
    {
        return [
            'listRoutines' => $this->listRoutines(...),
            'createRoutine' => $this->createRoutine(...),
            'updateRoutine' => $this->updateRoutine(...),
            'checkIn' => fn (array $args) => $this->mark($args, true),
            'undoCheckIn' => fn (array $args) => $this->mark($args, false),
            'archiveRoutine' => fn (array $args) => $this->archive($args, true),
            'restoreRoutine' => fn (array $args) => $this->archive($args, false),
        ];
    }

    private function listRoutines(array $args): array
    {
        $this->caller();
        $today = $this->cadenceRoutines->today();
        $archived = $args['archived'] ?? false;
        $rows = array_filter($this->cadenceRoutines->all($today), static fn ($row) => $row['archived'] === $archived);
        return ['account' => $this->userSession->getUsername(), 'today' => $today,
            'zone' => $this->timezoneModel->getCurrentTimezone()] + $this->page($rows, $args);
    }

    private function createRoutine(array $args): array
    {
        $this->caller();
        return $this->save(0, $args);
    }

    private function updateRoutine(array $args): array
    {
        $this->caller();
        $row = $this->routine($args);
        return $this->save($row['id'], $args + $row);
    }

    private function save(int $id, array $values): array
    {
        if (!$this->cadenceRoutines->save($id, $values['name'], $values['target'], $saved)) {
            $this->refuse('name: Use 1 to 80 characters; target: Use 1 to 7 days a week.');
        }
        return $this->result($saved);
    }

    private function mark(array $args, bool $done): array
    {
        $this->caller();
        $row = $this->routine($args);
        if ($row['archived']) {
            $this->refuse('Restore the routine first.');
        }
        if (!$this->cadenceRoutines->mark($row['id'], $this->cadenceRoutines->today(), $done)) {
            $this->refuse('The day or the routine has just changed. Read the list and try again.');
        }
        return $this->result($row['id']);
    }

    private function archive(array $args, bool $archive): array
    {
        $this->caller();
        $row = $this->routine($args);
        if (!$this->cadenceRoutines->archive($row['id'], $archive)) {
            $this->deny();
        }
        return $this->result($row['id']);
    }

    private function result(int $id): array
    {
        $today = $this->cadenceRoutines->today();
        return ['item' => $this->routine(['routine_id' => $id], $today), 'today' => $today];
    }

    private function routine(array $args, ?string $today = null): array
    {
        return array_column($this->cadenceRoutines->all($today), null, 'id')[$args['routine_id']] ?? $this->deny();
    }
}
