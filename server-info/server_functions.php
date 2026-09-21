<?php

declare(strict_types=1);

function runServerCommand(string $command): string
{
    if (!function_exists('shell_exec')) {
        return 'Функция shell_exec недоступна в текущей конфигурации PHP.';
    }

    $output = shell_exec($command . ' 2>&1');
    if ($output === null || trim($output) === '') {
        return 'Команда не вернула данных.';
    }

    return trim($output);
}

function getServerInformation(): array
{
    return [
        'whoami' => runServerCommand('whoami'),
        'id' => runServerCommand('id'),
        'ls -la /var/www/html' => runServerCommand('ls -la /var/www/html'),
        'ps aux' => runServerCommand('ps aux'),
    ];
}
