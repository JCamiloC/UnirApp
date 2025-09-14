<?php
@header('Content-Type: text/plain; charset=UTF-8');
echo "HEALTH OK\n";
echo "PHP: " . PHP_VERSION . "\n";
echo "SAPI: " . php_sapi_name() . "\n";
echo "Time: " . date('Y-m-d H:i:s') . "\n";
echo "DIR: " . __DIR__ . "\n";

// Probar mysqli si existe
if (class_exists('mysqli')) {
    echo "mysqli: disponible\n";
} else {
    echo "mysqli: NO disponible\n";
}

// Intentar conexión rápida si hay config
if (file_exists(__DIR__ . '/config/database.php')) {
    define('CRON_MODE', true);
    require __DIR__ . '/config/database.php';
    if (isset($GLOBALS['db']) && $GLOBALS['db'] instanceof mysqli && !$GLOBALS['db']->connect_error) {
        echo "DB: conexión OK\n";
        $GLOBALS['db']->close();
    } else {
        echo "DB: error de conexión\n";
    }
} else {
    echo "DB: sin archivo de config\n";
}
