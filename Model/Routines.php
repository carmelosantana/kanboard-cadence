<?php
namespace Kanboard\Plugin\Cadence\Model;

use DateTimeImmutable;
use DateTimeZone;
use Kanboard\Core\Base;
use PDO;

final class Routines extends Base
{
    public function today(?DateTimeImmutable $now = null): string
    {
        return ($now ?? new DateTimeImmutable())->setTimezone(new DateTimeZone($this->timezoneModel->getCurrentTimezone()))->format('Y-m-d');
    }

    public function all(?string $today = null): array
    {
        $today ??= $this->today();
        $monday = (new DateTimeImmutable($today))->modify('monday this week');
        $start = $monday->format('Y-m-d');
        $query = $this->db->getConnection()->prepare(
            'SELECT r.id, r.name, r.created_day, r.target, r.archived, d.local_day
             FROM cadence_routines r LEFT JOIN cadence_days d
             ON d.routine_id = r.id AND d.local_day BETWEEN ? AND ?
             WHERE r.user_id = ? ORDER BY r.id, d.local_day'
        );
        $query->execute([$monday->modify('-3 weeks')->format('Y-m-d'), $today, $this->userSession->getId()]);
        $rows = [];
        while ($record = $query->fetch(PDO::FETCH_ASSOC)) {
            $id = (int) $record['id'];
            $rows[$id] ??= ['id' => $id, 'name' => $record['name'], 'target' => (int) $record['target'],
                'created_day' => $record['created_day'], 'archived' => (bool) $record['archived'], 'count' => 0, 'done' => false, 'dates' => []];
            if ($record['local_day'] !== null) {
                $day = $record['local_day'];
                $rows[$id]['dates'][] = $day;
                $rows[$id]['count'] += (int) ($day >= $start);
                $rows[$id]['done'] = $day === $today;
            }
        }
        return array_values($rows);
    }

    /** @param int|null $saved the row that was written */
    public function save(int $id, string $name, int $target, ?int &$saved = null): bool
    {
        $name = trim($name);
        $owner = $this->userSession->getId();
        if ($owner < 1 || $name === '' || mb_strlen($name) > 80 || $target < 1 || $target > 7) {
            return false;
        }
        if ($id === 0) {
            $saved = (int) $this->db->table('cadence_routines')->persist([
                'user_id' => $owner, 'name' => $name, 'target' => $target, 'created_day' => $this->today(),
            ]);
            return $saved > 0;
        }
        $saved = $id;
        return $this->owned($id) && $this->db->table('cadence_routines')->eq('user_id', $owner)
            ->eq('id', $id)->update(['name' => $name, 'target' => $target]);
    }

    public function archive(int $id, bool $archive): bool
    {
        return $this->owned($id) && $this->db->table('cadence_routines')->eq('user_id', $this->userSession->getId())
            ->eq('id', $id)->update(['archived' => (int) $archive]);
    }

    private function owned(int $id, bool $active = false): bool
    {
        $query = $this->db->table('cadence_routines')->eq('user_id', $this->userSession->getId())->eq('id', $id);
        return ($active ? $query->eq('archived', 0) : $query)->exists();
    }

    public function mark(int $id, string $day, bool $done, ?string $today = null): bool
    {
        if ($day !== ($today ?? $this->today()) || !$this->owned($id, true)) {
            return false;
        }
        $pdo = $this->db->getConnection();
        $sql = 'DELETE FROM cadence_days WHERE routine_id = ? AND local_day = ?';
        if ($done) {
            $sql = 'INSERT INTO cadence_days (routine_id, local_day) VALUES (?, ?)' .
                ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
                    ? ' ON DUPLICATE KEY UPDATE local_day = local_day' : ' ON CONFLICT DO NOTHING');
        }
        return $pdo->prepare($sql)->execute([$id, $day]);
    }
}
