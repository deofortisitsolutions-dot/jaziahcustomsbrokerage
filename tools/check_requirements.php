<?php

$requiredPhp = '8.3.0';
$extensions = [
    'ctype', 'dom', 'fileinfo', 'filter', 'gd', 'iconv', 'libxml', 'mbstring',
    'pdo', 'pdo_mysql', 'simplexml', 'xml', 'xmlreader', 'xmlwriter', 'zip', 'zlib',
];
$failed = false;

echo "Shipment Management System requirement check\n";
$phpOk = version_compare(PHP_VERSION, $requiredPhp, '>=');
echo 'PHP: '.PHP_VERSION.($phpOk ? ' OK' : " FAIL (need >= $requiredPhp)")."\n";
$failed = $failed || ! $phpOk;

foreach ($extensions as $extension) {
    $loaded = extension_loaded($extension);
    echo str_pad($extension, 14).($loaded ? ' OK' : ' MISSING')."\n";
    $failed = $failed || ! $loaded;
}

function iniBytes(string $value): int
{
    $value = trim($value);
    $unit = strtolower(substr($value, -1));
    $number = (float) $value;

    return (int) ($number * match ($unit) {
        'g' => 1024 ** 3,
        'm' => 1024 ** 2,
        'k' => 1024,
        default => 1,
    });
}

$minimums = [
    'upload_max_filesize' => 32 * 1024 * 1024,
    'post_max_size' => 32 * 1024 * 1024,
    'memory_limit' => 512 * 1024 * 1024,
];
foreach ($minimums as $setting => $minimum) {
    $configured = (string) ini_get($setting);
    $bytes = iniBytes($configured);
    $ok = $setting === 'memory_limit' && $configured === '-1' ? true : $bytes >= $minimum;
    echo str_pad($setting, 22).$configured.($ok ? ' OK' : ' TOO LOW')."\n";
    $failed = $failed || ! $ok;
}

exit($failed ? 1 : 0);
