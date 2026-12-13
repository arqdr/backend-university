<?php
declare(strict_types=1);

namespace Marketplace\InterfaceAdapters\Http;

final class JsonView
{
    public function send(int $status, array $body): never
    {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($status);
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }
}
