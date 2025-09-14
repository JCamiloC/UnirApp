<?php
/**
 * Archivo de prueba para verificar que el sistema de reportes funciona
 */

// Configurar headers para respuesta JSON
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

try {
    // Verificar extensión y conexión a base de datos
    if (!class_exists('mysqli')) {
        throw new Exception('La extensión mysqli no está disponible en este PHP');
    }
    if (!defined('CRON_MODE')) { define('CRON_MODE', true); }
    // Capturar cualquier salida del include para no romper el JSON y poder reportarla
    ob_start();
    require_once __DIR__ . '/config/database.php';
    $includeOutput = trim(ob_get_clean());

    if (!isset($GLOBALS['db']) || !($GLOBALS['db'] instanceof mysqli)) {
        throw new Exception('No se pudo inicializar mysqli desde config/database.php');
    }
    if ($GLOBALS['db']->connect_error) {
        $msg = 'Conexión fallida (' . $GLOBALS['db']->connect_errno . '): ' . $GLOBALS['db']->connect_error;
        if (!empty($includeOutput)) { $msg .= ' | include: ' . $includeOutput; }
        throw new Exception($msg);
    }

    // Probar una consulta simple
    $ping = @$GLOBALS['db']->query('SELECT 1');
    if ($ping === false) {
        throw new Exception('Conectó pero la consulta SELECT 1 falló: ' . $GLOBALS['db']->error);
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Conexión exitosa',
        'timestamp' => date('Y-m-d H:i:s'),
    'database_status' => 'Conectado',
    'host_info' => $GLOBALS['db']->host_info
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
