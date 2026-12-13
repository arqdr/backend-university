<?php
declare(strict_types=1);

namespace Marketplace\InterfaceAdapters\Http;

use finfo;
use Marketplace\Infrastructure\MySqlConnection;
use Marketplace\Infrastructure\Profile\PdfRepository;
use RuntimeException;
use Throwable;

final readonly class ProfileController
{
    private const SESSION_TTL = 7200;
    private const PDF_LIMIT = 5 * 1024 * 1024;
    private const THEMES = ['light', 'dark', 'contrast'];

    public function __construct(private MySqlConnection $connection, private string $messagesPath)
    {
    }

    public function handle(array $server, array $query, array $post, array $uploads): void
    {
        header('Cache-Control: no-store');
        $method = $server['REQUEST_METHOD'];
        if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
            header('Allow: GET, HEAD, POST');
            http_response_code(405);
            exit;
        }

        try {
            $db = $this->connection->get();
            $documents = new PdfRepository($db);

            session_name('MARKETSESSID');
            session_cache_limiter('');
            session_set_save_handler(new \SessionStore($db, self::SESSION_TTL), true);
            if (!session_start([
                'use_strict_mode' => 1,
                'use_only_cookies' => 1,
                'use_trans_sid' => 0,
                'gc_maxlifetime' => self::SESSION_TTL,
                'gc_probability' => 1,
                'gc_divisor' => 100,
                'cookie_path' => '/practice4/',
                'cookie_httponly' => true,
                'cookie_samesite' => 'Lax',
                'cookie_secure' => ($server['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
            ])) {
                throw new RuntimeException('Session could not be started');
            }

            $session = session_id();
            $translations = require $this->messagesPath;
            $language = $_SESSION['language'] ?? 'ru';
            $theme = $_SESSION['theme'] ?? 'light';
            $name = $_SESSION['name'] ?? '';
            $text = $translations[$language];
            header('Content-Language: ' . $language);

            if (isset($query['download']) && $method !== 'POST') {
                $id = filter_var($query['download'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $document = $id === false ? null : $documents->find($session, $id);
                if (!$document) {
                    session_abort();
                    http_response_code(404);
                    header('Content-Type: text/plain; charset=UTF-8');
                    exit($text['missing']);
                }
                session_write_close();
                header('Content-Type: application/pdf');
                header('X-Content-Type-Options: nosniff');
                header('Content-Length: ' . $document['size_bytes']);
                header("Content-Disposition: attachment; filename=\"document.pdf\"; filename*=UTF-8''"
                    . rawurlencode($document['filename']));
                if ($method === 'GET') {
                    echo $document['content'];
                }
                exit;
            }

            $csrf = $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
            $error = null;
            if ($method === 'POST') {
                if (!is_string($post['csrf'] ?? null) || !hash_equals($csrf, $post['csrf'])) {
                    http_response_code(403);
                    $error = 'csrf_error';
                } elseif (($post['action'] ?? null) === 'preferences') {
                    $newName = is_string($post['name'] ?? null) ? trim($post['name']) : null;
                    $newTheme = $post['theme'] ?? null;
                    $newLanguage = $post['language'] ?? null;
                    if ($newName === null || !preg_match('/\A[\p{L}\p{N} _.@-]{0,40}\z/u', $newName)
                        || !in_array($newTheme, self::THEMES, true)
                        || !is_string($newLanguage) || !isset($translations[$newLanguage])
                    ) {
                        http_response_code(400);
                        $error = 'preferences_error';
                    } else {
                        $_SESSION['name'] = $newName;
                        $_SESSION['theme'] = $newTheme;
                        $_SESSION['language'] = $newLanguage;
                        $this->redirectAfterPost('saved');
                    }
                } elseif (($post['action'] ?? null) === 'upload') {
                    $pdf = $this->uploadedPdf($uploads['pdf'] ?? []);
                    if ($pdf === null) {
                        http_response_code(400);
                        $error = 'upload_error';
                    } else {
                        $documents->save($session, ...$pdf);
                        $this->redirectAfterPost('uploaded');
                    }
                } else {
                    http_response_code(400);
                    $error = 'request_error';
                }
            }

            $notice = $_SESSION['notice'] ?? null;
            if ($method === 'GET') {
                unset($_SESSION['notice']);
            }
            $files = $documents->listing($session);
            session_write_close();
        } catch (Throwable $exception) {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_abort();
            }
            error_log($exception->getMessage());
            http_response_code(500);
            header('Content-Type: text/plain; charset=UTF-8');
            exit('Ошибка сервера. Проверьте настройки MySQL и выполните practice4.sql для существующей базы.');
        }

        header('Content-Type: text/html; charset=UTF-8');
        $themes = self::THEMES;
        require __DIR__ . '/profile-view.php';
    }

    private function redirectAfterPost(string $notice): never
    {
        $_SESSION['notice'] = $notice;
        session_write_close();
        header('Location: /practice4/', true, 303);
        exit;
    }

    private function uploadedPdf(array $file): ?array
    {
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK
            || !is_string($file['name'] ?? null)
            || !is_string($file['tmp_name'] ?? null)
            || !is_uploaded_file($file['tmp_name'])
            || $file['size'] > self::PDF_LIMIT
        ) {
            return null;
        }
        $name = basename(str_replace('\\', '/', $file['name']));
        if (!preg_match('/\A[^\p{C}]{1,200}\.pdf\z/iu', $name)
            || (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) !== 'application/pdf'
        ) {
            return null;
        }
        $content = file_get_contents($file['tmp_name']);
        if ($content === false || !str_starts_with($content, '%PDF-')) {
            return null;
        }
        return [$name, strlen($content), $content];
    }
}
