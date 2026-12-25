<?php

declare(strict_types=1);

use App\Core\Application;
use App\Core\Autoloader;
use App\Core\Env;
use App\Core\ErrorHandler;

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

if (!defined('APP_PATH')) {
    define('APP_PATH', BASE_PATH . '/app');
}

if (!defined('STORAGE_PATH')) {
    define('STORAGE_PATH', BASE_PATH . '/storage');
}

if (!defined('PUBLIC_PATH')) {
    define('PUBLIC_PATH', BASE_PATH . '/public');
}

require APP_PATH . '/Core/Autoloader.php';
Autoloader::register(APP_PATH);

require APP_PATH . '/Helpers/functions.php';

Env::load(BASE_PATH . '/.env');

$config = [
    'app' => require APP_PATH . '/Config/app.php',
    'database' => require APP_PATH . '/Config/database.php',
    'rbac' => require APP_PATH . '/Config/rbac.php',
    'tugas_akhir' => require APP_PATH . '/Config/tugas_akhir.php',
];

date_default_timezone_set((string) ($config['app']['timezone'] ?? 'Asia/Jakarta'));

ErrorHandler::register((bool) ($config['app']['debug'] ?? false));

$application = new Application($config);
$application->run();
