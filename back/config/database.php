<?php
$host = 'localhost';
$dbName   = 'unircomu_app';
$user = 'unircomu_usuario';
$pass = 'unircomu@2025';

// Evitar warnings visibles si se incluye desde web y capturar mensajes en el caller
$_mysqli = @new mysqli($host, $user, $pass, $dbName);
if ($_mysqli->connect_error) {
    $msg = 'Error de conexión: ' . $_mysqli->connect_error;
    if (defined('CRON_MODE') && CRON_MODE) {
        echo $msg . "\n";
    } else {
        die($msg);
    }
}

// Establecer codificación UTF-8
@$_mysqli->set_charset('utf8');

// Exponer como $db y $GLOBALS['db'] para compatibilidad
$db = $_mysqli;
$GLOBALS['db'] = $_mysqli;

?>
