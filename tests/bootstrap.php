<?php

$testRoot = sys_get_temp_dir().DIRECTORY_SEPARATOR.'jaziah-tests-'.getmypid();
$compiledViews = $testRoot.DIRECTORY_SEPARATOR.'framework'.DIRECTORY_SEPARATOR.'views';

$testEnvironment = [
    'APP_ENV' => 'testing',
    'APP_KEY' => 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
    'APP_MAINTENANCE_DRIVER' => 'file',
    'BCRYPT_ROUNDS' => '4',
    'CACHE_STORE' => 'array',
    'DB_CONNECTION' => 'sqlite',
    'DB_DATABASE' => ':memory:',
    'LOG_CHANNEL' => 'null',
    'MAIL_MAILER' => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'SESSION_DRIVER' => 'array',
];
foreach ($testEnvironment as $variable => $value) {
    putenv($variable.'='.$value);
    $_ENV[$variable] = $value;
    $_SERVER[$variable] = $value;
}

$connection = getenv('DB_CONNECTION') ?: ($_ENV['DB_CONNECTION'] ?? null);
$database = getenv('DB_DATABASE') ?: ($_ENV['DB_DATABASE'] ?? null);
if ($connection === 'sqlite') {
    if ($database !== ':memory:') {
        throw new RuntimeException('Tests may only use an in-memory SQLite database.');
    }
} elseif (! is_string($database) || ! str_ends_with($database, '_test')) {
    throw new RuntimeException('Refusing to run tests against a database that does not end in _test.');
}

if (! is_dir($compiledViews)) {
    mkdir($compiledViews, 0777, true);
}

putenv('VIEW_COMPILED_PATH='.$compiledViews);
$_ENV['VIEW_COMPILED_PATH'] = $compiledViews;
$_SERVER['VIEW_COMPILED_PATH'] = $compiledViews;

$relativeCacheDirectory = 'storage'.DIRECTORY_SEPARATOR.'framework'.DIRECTORY_SEPARATOR.'testing'
    .DIRECTORY_SEPARATOR.getmypid().DIRECTORY_SEPARATOR.'bootstrap'.DIRECTORY_SEPARATOR.'cache';
$cacheDirectory = dirname(__DIR__).DIRECTORY_SEPARATOR.$relativeCacheDirectory;
if (! is_dir($cacheDirectory)) {
    mkdir($cacheDirectory, 0777, true);
}

foreach ([
    'APP_CONFIG_CACHE' => 'config.php',
    'APP_EVENTS_CACHE' => 'events.php',
    'APP_PACKAGES_CACHE' => 'packages.php',
    'APP_ROUTES_CACHE' => 'routes.php',
    'APP_SERVICES_CACHE' => 'services.php',
] as $variable => $filename) {
    $path = $relativeCacheDirectory.DIRECTORY_SEPARATOR.$filename;
    putenv($variable.'='.$path);
    $_ENV[$variable] = $path;
    $_SERVER[$variable] = $path;
}

$privateStorage = $testRoot.DIRECTORY_SEPARATOR.'private';
putenv('LOCAL_FILESYSTEM_ROOT='.$privateStorage);
$_ENV['LOCAL_FILESYSTEM_ROOT'] = $privateStorage;
$_SERVER['LOCAL_FILESYSTEM_ROOT'] = $privateStorage;

require dirname(__DIR__).'/vendor/autoload.php';
