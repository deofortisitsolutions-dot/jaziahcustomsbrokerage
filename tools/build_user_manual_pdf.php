<?php

$root = dirname(__DIR__);
$nodeScript = $root.DIRECTORY_SEPARATOR.'tools'.DIRECTORY_SEPARATOR.'build_user_manual_pdf.mjs';
$node = PHP_OS_FAMILY === 'Windows' ? 'node.exe' : 'node';

$command = escapeshellcmd($node).' '.escapeshellarg($nodeScript);
passthru($command, $exitCode);
exit($exitCode);
