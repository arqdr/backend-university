<?php
declare(strict_types=1);

require __DIR__ . '/SessionStore.php';

const SESSION_TTL = 7200;
const PDF_LIMIT = 5 * 1024 * 1024;
const THEMES = ['light', 'dark', 'contrast'];

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirectAfterPost(string $notice): never
{
    $_SESSION['notice'] = $notice;
    session_write_close();
    header('Location: /practice4/', true, 303);
    exit;
}

function uploadedPdf(array $file): ?array
{
    if (($file['error'] ?? null) !== UPLOAD_ERR_OK
        || !is_string($file['name'] ?? null)
        || !is_string($file['tmp_name'] ?? null)
        || !is_uploaded_file($file['tmp_name'])
        || $file['size'] > PDF_LIMIT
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

header('Cache-Control: no-store');
$method = $_SERVER['REQUEST_METHOD'];
if (!in_array($method, ['GET', 'HEAD', 'POST'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $db = new mysqli(
        getenv('DB_HOST') ?: 'db',
        getenv('DB_USER') ?: 'user',
        getenv('DB_PASSWORD') ?: 'password',
        getenv('DB_NAME') ?: 'appDB'
    );
    $db->set_charset('utf8mb4');

    session_name('MARKETSESSID');
    session_cache_limiter('');
    session_set_save_handler(new SessionStore($db, SESSION_TTL), true);
    if (!session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'use_trans_sid' => 0,
        'gc_maxlifetime' => SESSION_TTL,
        'gc_probability' => 1,
        'gc_divisor' => 100,
        'cookie_path' => '/practice4/',
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'cookie_secure' => ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
    ])) {
        throw new RuntimeException('Session could not be started');
    }

    $session = session_id();
    $translations = require __DIR__ . '/messages.php';
    $language = $_SESSION['language'] ?? 'ru';
    $theme = $_SESSION['theme'] ?? 'light';
    $name = $_SESSION['name'] ?? '';
    $text = $translations[$language];
    header('Content-Language: ' . $language);

    if (isset($_GET['download']) && $method !== 'POST') {
        $id = filter_var($_GET['download'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $document = $id === false ? null : $db->execute_query(
            'SELECT filename, size_bytes, content FROM practice4_pdfs WHERE id = ? AND session_key = ?',
            [$id, $session]
        )->fetch_assoc();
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
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($csrf, $_POST['csrf'])) {
            http_response_code(403);
            $error = 'csrf_error';
        } elseif (($_POST['action'] ?? null) === 'preferences') {
            $newName = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : null;
            $newTheme = $_POST['theme'] ?? null;
            $newLanguage = $_POST['language'] ?? null;
            if ($newName === null || !preg_match('/\A[\p{L}\p{N} _.@-]{0,40}\z/u', $newName)
                || !in_array($newTheme, THEMES, true)
                || !is_string($newLanguage) || !isset($translations[$newLanguage])
            ) {
                http_response_code(400);
                $error = 'preferences_error';
            } else {
                $_SESSION['name'] = $newName;
                $_SESSION['theme'] = $newTheme;
                $_SESSION['language'] = $newLanguage;
                redirectAfterPost('saved');
            }
        } elseif (($_POST['action'] ?? null) === 'upload') {
            $pdf = uploadedPdf($_FILES['pdf'] ?? []);
            if ($pdf === null) {
                http_response_code(400);
                $error = 'upload_error';
            } else {
                $db->execute_query(
                    'INSERT INTO practice4_pdfs (session_key, filename, size_bytes, content) VALUES (?, ?, ?, ?)',
                    [$session, ...$pdf]
                );
                redirectAfterPost('uploaded');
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
    $files = $db->execute_query(
        'SELECT id, filename, size_bytes FROM practice4_pdfs WHERE session_key = ? ORDER BY id DESC',
        [$session]
    )->fetch_all(MYSQLI_ASSOC);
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
?>
<!doctype html>
<html lang="<?= h($language) ?>" data-theme="<?= h($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($text['title']) ?></title>
    <link rel="stylesheet" href="/practice4/profile.css">
</head>
<body>
<main>
    <header>
        <a href="/"><?= h($text['home']) ?></a>
        <h1><?= h($text['title']) ?></h1>
        <p class="greeting"><?= h(sprintf($text['welcome'], $name === '' ? $text['guest'] : $name)) ?></p>
    </header>

    <?php if ($error !== null): ?>
        <p class="message error" role="alert"><?= h($text[$error]) ?></p>
    <?php elseif ($notice !== null): ?>
        <p class="message" role="status"><?= h($text[$notice]) ?></p>
    <?php endif; ?>

    <section aria-labelledby="preferences">
        <h2 id="preferences"><?= h($text['settings']) ?></h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" name="action" value="preferences">
            <div class="fields">
                <label><?= h($text['name']) ?>
                    <input type="text" name="name" maxlength="40" value="<?= h($name) ?>">
                </label>
                <label><?= h($text['theme']) ?>
                    <select name="theme">
                        <?php foreach (THEMES as $option): ?>
                            <option value="<?= h($option) ?>"<?= $option === $theme ? ' selected' : '' ?>><?= h($text[$option]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label><?= h($text['language']) ?>
                    <select name="language">
                        <option value="ru"<?= $language === 'ru' ? ' selected' : '' ?>>Русский</option>
                        <option value="en"<?= $language === 'en' ? ' selected' : '' ?>>English</option>
                    </select>
                </label>
            </div>
            <button type="submit"><?= h($text['save']) ?></button>
        </form>
    </section>

    <section aria-labelledby="upload">
        <h2 id="upload"><?= h($text['upload']) ?></h2>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
            <input type="hidden" name="action" value="upload">
            <label><?= h($text['select_file']) ?>
                <input type="file" name="pdf" accept=".pdf,application/pdf" required>
            </label>
            <button type="submit"><?= h($text['upload_button']) ?></button>
        </form>
    </section>

    <section aria-labelledby="documents">
        <h2 id="documents"><?= h($text['documents']) ?></h2>
        <?php if ($files === []): ?>
            <p><?= h($text['empty']) ?></p>
        <?php else: ?>
            <ul class="documents">
                <?php foreach ($files as $file): ?>
                    <li>
                        <span><?= h($file['filename']) ?> <small><?= number_format($file['size_bytes'] / 1024, 1) ?> KB</small></span>
                        <a href="?download=<?= (int)$file['id'] ?>"><?= h($text['download']) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
