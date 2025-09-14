<?php
// Archivo de prueba para verificar la conexión y consulta de empleados
header('Content-Type: application/json; charset=utf-8');

try {
    // Incluir configuración de base de datos
    require_once 'back/config/database.php';
    
    // Verificar conexión
    if (!isset($db) || !$db) {
        throw new Exception('No hay conexión a la base de datos');
    }
    
    echo json_encode([
        'step' => 1,
        'message' => 'Conexión a BD exitosa',
        'db_info' => [
            'host' => $db->get_server_info(),
            'charset' => $db->character_set_name()
        ]
    ]);
    echo "\n";
    
    // Probar consulta simple
    $result = $db->query("SELECT COUNT(*) as total FROM usuarios WHERE perfil = 'empleado'");
    if (!$result) {
        throw new Exception('Error en consulta: ' . $db->error);
    }
    
    $row = $result->fetch_assoc();
    echo json_encode([
        'step' => 2,
        'message' => 'Consulta exitosa',
        'total_empleados' => $row['total']
    ]);
    echo "\n";
    
    // Obtener empleados
    $result = $db->query("SELECT id, nombre, correo, perfil, sede FROM usuarios WHERE perfil = 'empleado' ORDER BY nombre LIMIT 10");
    if (!$result) {
        throw new Exception('Error al obtener empleados: ' . $db->error);
    }
    
    $empleados = [];
    while ($row = $result->fetch_assoc()) {
        $empleados[] = $row;
    }
    
    echo json_encode([
        'step' => 3,
        'message' => 'Empleados obtenidos exitosamente',
        'empleados' => $empleados,
        'count' => count($empleados)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'error' => true,
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
}
?>
