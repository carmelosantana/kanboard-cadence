<?php
namespace Kanboard\Plugin\Cadence\Schema;

use PDO;

const VERSION = 1;

function version_1(PDO $pdo): void
{
    $pdo->exec('CREATE TABLE IF NOT EXISTS cadence_routines (
        id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        user_id INTEGER NOT NULL,
        name VARCHAR(80) NOT NULL,
        created_day CHAR(10) NOT NULL,
        target INTEGER NOT NULL CHECK (target BETWEEN 1 AND 7),
        archived INTEGER NOT NULL DEFAULT 0,
        FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
    ) ENGINE=InnoDB CHARSET=utf8mb4');
    $pdo->exec('CREATE TABLE IF NOT EXISTS cadence_days (
        routine_id INTEGER NOT NULL,
        local_day CHAR(10) NOT NULL,
        PRIMARY KEY (routine_id, local_day),
        FOREIGN KEY (routine_id) REFERENCES cadence_routines (id) ON DELETE CASCADE
    ) ENGINE=InnoDB CHARSET=utf8mb4');
}
