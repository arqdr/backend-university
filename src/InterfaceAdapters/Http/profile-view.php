<?php
$h = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="<?= $h($language) ?>" data-theme="<?= $h($theme) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $h($text['title']) ?></title>
    <link rel="stylesheet" href="/practice4/profile.css">
</head>
<body>
<main>
    <header>
        <a href="/"><?= $h($text['home']) ?></a>
        <h1><?= $h($text['title']) ?></h1>
        <p class="greeting"><?= $h(sprintf($text['welcome'], $name === '' ? $text['guest'] : $name)) ?></p>
    </header>

    <?php if ($error !== null): ?>
        <p class="message error" role="alert"><?= $h($text[$error]) ?></p>
    <?php elseif ($notice !== null): ?>
        <p class="message" role="status"><?= $h($text[$notice]) ?></p>
    <?php endif; ?>

    <section aria-labelledby="preferences">
        <h2 id="preferences"><?= $h($text['settings']) ?></h2>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
            <input type="hidden" name="action" value="preferences">
            <div class="fields">
                <label><?= $h($text['name']) ?>
                    <input type="text" name="name" maxlength="40" value="<?= $h($name) ?>">
                </label>
                <label><?= $h($text['theme']) ?>
                    <select name="theme">
                        <?php foreach ($themes as $option): ?>
                            <option value="<?= $h($option) ?>"<?= $option === $theme ? ' selected' : '' ?>><?= $h($text[$option]) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label><?= $h($text['language']) ?>
                    <select name="language">
                        <option value="ru"<?= $language === 'ru' ? ' selected' : '' ?>>Русский</option>
                        <option value="en"<?= $language === 'en' ? ' selected' : '' ?>>English</option>
                    </select>
                </label>
            </div>
            <button type="submit"><?= $h($text['save']) ?></button>
        </form>
    </section>

    <section aria-labelledby="upload">
        <h2 id="upload"><?= $h($text['upload']) ?></h2>
        <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf" value="<?= $h($csrf) ?>">
            <input type="hidden" name="action" value="upload">
            <label><?= $h($text['select_file']) ?>
                <input type="file" name="pdf" accept=".pdf,application/pdf" required>
            </label>
            <button type="submit"><?= $h($text['upload_button']) ?></button>
        </form>
    </section>

    <section aria-labelledby="documents">
        <h2 id="documents"><?= $h($text['documents']) ?></h2>
        <?php if ($files === []): ?>
            <p><?= $h($text['empty']) ?></p>
        <?php else: ?>
            <ul class="documents">
                <?php foreach ($files as $file): ?>
                    <li>
                        <span><?= $h($file['filename']) ?> <small><?= number_format($file['size_bytes'] / 1024, 1) ?> KB</small></span>
                        <a href="?download=<?= (int)$file['id'] ?>"><?= $h($text['download']) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
