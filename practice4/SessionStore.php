<?php
declare(strict_types=1);

final class SessionStore implements SessionHandlerInterface, SessionUpdateTimestampHandlerInterface
{
    private ?string $lock = null;

    public function __construct(private mysqli $db, private int $ttl)
    {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        if ($this->lock !== null) {
            $this->db->execute_query('SELECT RELEASE_LOCK(?)', [$this->lock]);
            $this->lock = null;
        }
        return true;
    }

    public function validateId(string $id): bool
    {
        return (bool)$this->db->execute_query(
            'SELECT 1 FROM practice4_sessions WHERE session_key = ? AND expires_at > ?',
            [$id, time()]
        )->fetch_row();
    }

    public function read(string $id): string|false
    {
        // Serialize requests that use the same session, as PHP's file handler does.
        $lock = hash('sha256', 'backend-university/session/' . $id);
        $row = $this->db->execute_query('SELECT GET_LOCK(?, 5)', [$lock])->fetch_row();
        if ((int)($row[0] ?? 0) !== 1) {
            return false;
        }
        $this->lock = $lock;
        $row = $this->db->execute_query(
            'SELECT payload FROM practice4_sessions WHERE session_key = ? AND expires_at > ?',
            [$id, time()]
        )->fetch_assoc();
        return $row['payload'] ?? '';
    }

    public function write(string $id, string $data): bool
    {
        $this->db->execute_query(
            'INSERT INTO practice4_sessions (session_key, payload, expires_at)
             VALUES (?, ?, ?) AS incoming
             ON DUPLICATE KEY UPDATE payload = incoming.payload, expires_at = incoming.expires_at',
            [$id, $data, time() + $this->ttl]
        );
        return true;
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        $this->db->execute_query(
            'UPDATE practice4_sessions SET expires_at = ? WHERE session_key = ?',
            [time() + $this->ttl, $id]
        );
        return true;
    }

    public function destroy(string $id): bool
    {
        $this->db->execute_query('DELETE FROM practice4_sessions WHERE session_key = ?', [$id]);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        $this->db->execute_query('DELETE FROM practice4_sessions WHERE expires_at <= ?', [time()]);
        return $this->db->affected_rows;
    }
}
