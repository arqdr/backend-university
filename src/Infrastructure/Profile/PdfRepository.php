<?php
declare(strict_types=1);

namespace Marketplace\Infrastructure\Profile;

use mysqli;

final readonly class PdfRepository
{
    public function __construct(private mysqli $db)
    {
    }

    public function listing(string $session): array
    {
        return $this->db->execute_query(
            'SELECT id, filename, size_bytes FROM practice4_pdfs WHERE session_key = ? ORDER BY id DESC',
            [$session]
        )->fetch_all(MYSQLI_ASSOC);
    }

    public function find(string $session, int $id): ?array
    {
        return $this->db->execute_query(
            'SELECT filename, size_bytes, content FROM practice4_pdfs WHERE id = ? AND session_key = ?',
            [$id, $session]
        )->fetch_assoc();
    }

    public function save(string $session, string $name, int $size, string $content): void
    {
        $this->db->execute_query(
            'INSERT INTO practice4_pdfs (session_key, filename, size_bytes, content) VALUES (?, ?, ?, ?)',
            [$session, $name, $size, $content]
        );
    }
}
