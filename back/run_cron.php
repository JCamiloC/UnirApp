<?php
// Envoltura para ejecutar el cron desde web si el hosting bloquea acceder directamente a cron.php
// Por defecto ejecuta en DRY-RUN (sin escribir). Para ejecutar real, usar ?dry=0
@header('Content-Type: text/plain; charset=UTF-8');
@ini_set('display_errors', '1');
@ini_set('display_startup_errors', '1');
@error_reporting(E_ALL);

if (!defined('CRON_MODE')) {
    define('CRON_MODE', true);
}

// Si no se especifica, forzar dry=1 por seguridad
if (!isset($_GET['dry'])) {
    $_GET['dry'] = '1';
}

echo "RUNNER: Ejecutando cron.php (dry=" . ($_GET['dry'] === '1' ? '1' : '0') . ")\n";
echo "PHP Version: " . PHP_VERSION . "\n";

require __DIR__ . '/cron.php';
