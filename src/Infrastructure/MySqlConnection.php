<?php
declare(strict_types=1);

namespace Marketplace\Infrastructure;

use mysqli;

final class MySqlConnection
{
    private ?mysqli $db = null;

    public function get(): mysqli
    {
        if ($this->db === null) {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $db = new mysqli(
                getenv('DB_HOST') ?: 'db',
                getenv('DB_USER') ?: 'user',
                getenv('DB_PASSWORD') ?: 'password',
                getenv('DB_NAME') ?: 'appDB'
            );
            $db->set_charset('utf8mb4');
            $this->db = $db;
        }
        return $this->db;
    }
}
