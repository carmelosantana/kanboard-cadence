<?php
namespace Kanboard\Plugin\Cadence\Api;

use JsonRPC\Exception\AccessDeniedException;
use Pimple\Container;

final class Procedure
{
    public function __construct(private Container $container) {}

    public function getMyRoutines(): array
    {
        if ($this->container['api']->getUsername() === 'jsonrpc' || $this->container['userSession']->getId() < 1) {
            throw new AccessDeniedException();
        }
        $routines = $this->container['cadenceRoutines'];
        $today = $routines->today();
        $result = [];
        foreach ($routines->all($today) as $row) {
            if (!$row['archived']) {
                $result[] = ['id' => $row['id'], 'name' => $row['name'], 'target' => $row['target'],
                    'count' => $row['count'], 'done' => $row['done'], 'today' => $today];
            }
        }
        return $result;
    }
}
