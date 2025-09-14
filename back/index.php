<?php
// Configurar headers para JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Manejar preflight OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Incluir configuración de base de datos
require_once __DIR__ . '/config/database.php';

// Incluir rutas
require_once __DIR__ . '/routes/web.php';

// Si no se encontró ninguna ruta, devolver error 404
http_response_code(404);
echo json_encode(['success' => false, 'error' => 'Ruta no encontrada']);
?>