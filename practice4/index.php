<?php
declare(strict_types=1);

use Marketplace\Infrastructure\MySqlConnection;
use Marketplace\InterfaceAdapters\Http\ProfileController;

require '/opt/backend/vendor/autoload.php';
require __DIR__ . '/SessionStore.php';

(new ProfileController(new MySqlConnection(), __DIR__ . '/messages.php'))->handle($_SERVER, $_GET, $_POST, $_FILES);
