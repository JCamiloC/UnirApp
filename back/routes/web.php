<?php
// Configurar headers para respuestas JSON
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Iniciar buffer de salida para evitar problemas con respuestas JSON
ob_start();

// Iniciar sesión para usar variables de sesión
session_start();

// Configuración de base de datos
require_once __DIR__ . '/../config/database.php';

// Incluir middleware de autenticación
require_once __DIR__ . '/../middleware/auth.php';

// Rutas para Sedes
require_once __DIR__ . '/../controllers/SedeController.php';
$sedeController = new SedeController();
if ($_SERVER['REQUEST_METHOD'] === 'GET' && strpos($_SERVER['REQUEST_URI'], '/back/sedes') !== false) {
    $sedeController->index();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($_SERVER['REQUEST_URI'], '/back/sedes') !== false) {
    $sedeController->store();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'PUT' && preg_match('#/back/sedes/(\d+)#', $_SERVER['REQUEST_URI'], $matches)) {
    $sedeController->update($matches[1]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && preg_match('#/back/sedes/(\d+)#', $_SERVER['REQUEST_URI'], $matches)) {
    $sedeController->destroy($matches[1]);
    exit;
}

// Rutas para Empleado
require_once __DIR__ . '/../controllers/EmpleadoController.php';
$empleadoController = new EmpleadoController();
if ($_SERVER['REQUEST_METHOD'] === 'GET' && strpos($_SERVER['REQUEST_URI'], '/back/empleado/info') !== false) {
    $empleadoController->infoSesion();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && preg_match('#/back/empleado/tarea/([0-9]+)$#', $_SERVER['REQUEST_URI'], $matches)) {
    $empleadoController->detalleTarea($matches[1]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && strpos($_SERVER['REQUEST_URI'], '/back/empleado/tareas') !== false) {
    $empleadoController->tareas();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && preg_match('#/back/empleado/tarea/([0-9]+)/estado#', $_SERVER['REQUEST_URI'], $matches)) {
    $data = json_decode(file_get_contents('php://input'), true);
    $nuevo_estado = $data['estado'] ?? '';
    $empleadoController->cambiarEstadoTarea($matches[1], $nuevo_estado);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && preg_match('#/back/empleado/tarea/([0-9]+)/observaciones#', $_SERVER['REQUEST_URI'], $matches)) {
    $empleadoController->actualizarObservaciones($matches[1]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && preg_match('#/back/empleado/tarea/([0-9]+)/finalizar#', $_SERVER['REQUEST_URI'], $matches)) {
    $empleadoController->finalizarTareaConSoporte($matches[1]);
    exit;
}

// Rutas para monitorear tareas
require_once __DIR__ . '/../controllers/MonitorearController.php';
$monitorearController = new MonitorearController();
if ($_SERVER['REQUEST_METHOD'] === 'GET' && strpos($_SERVER['REQUEST_URI'], '/back/monitorear/empleados') !== false) {
    $monitorearController->empleados();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && preg_match('#/back/monitorear/tareas/([0-9]+)#', $_SERVER['REQUEST_URI'], $matches)) {
    $monitorearController->tareasPorEmpleado($matches[1]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && preg_match('#/back/monitorear/eliminar-tarea/([0-9]+)#', $_SERVER['REQUEST_URI'], $matches)) {
    $monitorearController->eliminarTarea($matches[1]);
    exit;
}

// Rutas para Asignación de Tareas
require_once __DIR__ . '/../controllers/AsignacionTareaController.php';
$asignacionController = new AsignacionTareaController();
if ($_SERVER['REQUEST_METHOD'] === 'GET' && strpos($_SERVER['REQUEST_URI'], '/back/empleados') !== false) {
    $asignacionController->empleados();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && preg_match('#/back/tareas/([0-9]+)#', $_SERVER['REQUEST_URI'], $matches)) {
    $asignacionController->detalleTarea($matches[1]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && strpos($_SERVER['REQUEST_URI'], '/back/tareas-activas') !== false) {
    $asignacionController->tareasActivas();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($_SERVER['REQUEST_URI'], '/back/asignar-tarea') !== false) {
    $asignacionController->asignar();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($_SERVER['REQUEST_URI'], '/back/asignar-todas-tareas') !== false) {
    $asignacionController->asignarTodas();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($_SERVER['REQUEST_URI'], '/back/asignar-todos-empleados') !== false) {
    $asignacionController->asignarATodosLosEmpleados();
    exit;
}


function debug_log($msg) {
    file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . ' ' . $msg . "\n", FILE_APPEND);
}

try {
    require_once __DIR__ . '/../controllers/SedeController.php';
    if (!class_exists('SedeController')) {
        debug_log('SedeController class not found after require.');
        throw new Exception('SedeController class not found');
    }
    $sedeController = new SedeController();
} catch (Throwable $e) {
    debug_log('Error cargando SedeController: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error cargando SedeController', 'msg' => $e->getMessage()]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && strpos($_SERVER['REQUEST_URI'], '/back/sedes') !== false) {
    $sedeController->index();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($_SERVER['REQUEST_URI'], '/back/sedes') !== false) {
    $sedeController->store();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'PUT' && preg_match('#/back/sedes/(\d+)#', $_SERVER['REQUEST_URI'], $matches)) {
    $sedeController->update($matches[1]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'PATCH' && preg_match('#/back/sedes/(\d+)/state#', $_SERVER['REQUEST_URI'], $matches)) {
    $sedeController->changeState($matches[1]);
    exit;
}

// Rutas para Login
try {
    require_once __DIR__ . '/../controllers/LoginController.php';
    if (!class_exists('LoginController')) {
        debug_log('LoginController class not found after require.');
        throw new Exception('LoginController class not found');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && (strpos($_SERVER['REQUEST_URI'], '/back/login') !== false)) {
        file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . " [WEB] LLEGA A RUTA LOGIN\n", FILE_APPEND);
        header('Content-Type: application/json');
        // Respuesta de prueba para frontend
        if (isset($_GET['test'])) {
            echo json_encode(['success' => false, 'msg' => 'Llega a web.php pero no llama controller']);
            exit;
        }
        $loginController = new LoginController();
        $loginController->login();
        exit;
    }
} catch (Throwable $e) {
    debug_log('Error cargando LoginController: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error cargando LoginController', 'msg' => $e->getMessage()]);
    exit;
}

// Rutas para Tareas
try {
    require_once __DIR__ . '/../controllers/TareaController.php';
    if (!class_exists('TareaController')) {
        debug_log('TareaController class not found after require.');
        throw new Exception('TareaController class not found');
    }
    $tareaController = new TareaController();
} catch (Throwable $e) {
    debug_log('Error cargando TareaController: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error cargando TareaController', 'msg' => $e->getMessage()]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && strpos($_SERVER['REQUEST_URI'], '/back/tareas') !== false) {
    $tareaController->index();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($_SERVER['REQUEST_URI'], '/back/tareas') !== false) {
    $tareaController->store();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'PUT' && preg_match('#/back/tareas/(\d+)#', $_SERVER['REQUEST_URI'], $matches)) {
    $tareaController->update($matches[1]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && preg_match('#/back/tareas/(\d+)#', $_SERVER['REQUEST_URI'], $matches)) {
    $tareaController->delete($matches[1]);
    exit;
}


// Rutas para Usuarios
try {
    require_once __DIR__ . '/../controllers/UsuarioController.php';
    if (!class_exists('UsuarioController')) {
        debug_log('UsuarioController class not found after require.');
        throw new Exception('UsuarioController class not found');
    }
    $usuarioController = new UsuarioController();
} catch (Throwable $e) {
    debug_log('Error cargando UsuarioController: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Error cargando UsuarioController', 'msg' => $e->getMessage()]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'GET' && strpos($_SERVER['REQUEST_URI'], '/back/usuarios') !== false) {
    $usuarioController->index();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && strpos($_SERVER['REQUEST_URI'], '/back/usuarios') !== false) {
    $usuarioController->store();
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'PUT' && preg_match('#/back/usuarios/(\d+)#', $_SERVER['REQUEST_URI'], $matches)) {
    $usuarioController->update($matches[1]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'DELETE' && preg_match('#/back/usuarios/(\d+)#', $_SERVER['REQUEST_URI'], $matches)) {
    $usuarioController->delete($matches[1]);
    exit;
}

// NUEVAS RUTAS PARA MANEJO DE SESIONES Y REPORTES

// Manejar acciones por parámetro GET o POST
$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    // Funciones de autenticación y sesión
    case 'login':
        try {
            require_once __DIR__ . '/../controllers/LoginController.php';
            $loginController = new LoginController();
            $loginController->login();
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Error al procesar login']);
        }
        exit;
        
    case 'logout':
        try {
            require_once __DIR__ . '/../controllers/LoginController.php';
            $loginController = new LoginController();
            $loginController->logout();
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Error al cerrar sesión']);
        }
        exit;
        
    case 'verificar_sesion':
        try {
            require_once __DIR__ . '/../controllers/LoginController.php';
            $loginController = new LoginController();
            $loginController->verificarSesion();
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Error al verificar sesión']);
        }
        exit;
        
    case 'renovar_sesion':
        try {
            require_once __DIR__ . '/../controllers/LoginController.php';
            $loginController = new LoginController();
            $loginController->renovar();
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Error al renovar sesión']);
        }
        exit;
        
    // Funciones de reportes
    case 'obtener_empleados':
        obtenerEmpleados();
        exit;
        
    case 'reporte_empleado':
        generarReporteEmpleado();
        exit;
        
    case 'reporte_general':
        generarReporteGeneral();
        exit;
        
    case 'reporte_fecha':
        generarReporteFecha();
        exit;
        
    case 'detalle_actividad':
        obtenerDetalleActividad();
        exit;
        
    // Funciones de evaluación de proveedores
    case 'guardar_evaluacion_proveedor':
        require_once __DIR__ . '/../controllers/EvaluacionProveedorController.php';
        $controller = new EvaluacionProveedorController();
        $controller->guardarEvaluacion();
        exit;
        
    case 'obtener_evaluaciones_proveedores':
        try {
            debug_log('[web] accion obtener_evaluaciones_proveedores');
            require_once __DIR__ . '/../controllers/EvaluacionProveedorController.php';
            $controller = new EvaluacionProveedorController();
            $controller->obtenerEvaluaciones();
        } catch (Throwable $e) {
            debug_log('[web] ERROR obtener_evaluaciones_proveedores: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success'=>false,'error'=>'Error interno en obtener evaluaciones']);
        }
        exit;
        
    case 'obtener_ranking_proveedores':
        require_once __DIR__ . '/../controllers/EvaluacionProveedorController.php';
        $controller = new EvaluacionProveedorController();
        $controller->obtenerRanking();
        exit;
        
    case 'obtener_estadisticas_proveedores':
        require_once __DIR__ . '/../controllers/EvaluacionProveedorController.php';
        $controller = new EvaluacionProveedorController();
        $controller->obtenerEstadisticas();
        exit;
        
    case 'detalle_evaluacion_proveedor':
        require_once __DIR__ . '/../controllers/EvaluacionProveedorController.php';
        $controller = new EvaluacionProveedorController();
        $controller->obtenerDetalleEvaluacion($_GET['id'] ?? 0);
        exit;
        
    case 'eliminar_evaluacion_proveedor':
        require_once __DIR__ . '/../controllers/EvaluacionProveedorController.php';
        $controller = new EvaluacionProveedorController();
        $controller->eliminarEvaluacion($_GET['id'] ?? 0);
        exit;
        
    case 'crear_tabla_proveedores':
        require_once __DIR__ . '/../controllers/EvaluacionProveedorController.php';
        $controller = new EvaluacionProveedorController();
        $controller->crearTabla();
        exit;

    // NUEVAS: Plantillas de evaluaciones de proveedores
    case 'crear_plantilla_evaluacion':
        require_once __DIR__ . '/../controllers/EvaluacionProveedorController.php';
        $controller = new EvaluacionProveedorController();
        $controller->crearPlantilla();
        exit;

    case 'listar_plantillas_admin':
        try {
            debug_log('[web] accion listar_plantillas_admin');
            require_once __DIR__ . '/../controllers/EvaluacionProveedorController.php';
            $controller = new EvaluacionProveedorController();
            $controller->listarPlantillasAdmin();
        } catch (Throwable $e) {
            debug_log('[web] ERROR listar_plantillas_admin: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success'=>false,'error'=>'Error interno en listar plantillas']);
        }
        exit;

    case 'listar_plantillas_disponibles':
        require_once __DIR__ . '/../controllers/EvaluacionProveedorController.php';
        $controller = new EvaluacionProveedorController();
        $controller->listarPlantillasDisponibles();
        exit;

    case 'obtener_plantilla_evaluacion':
        require_once __DIR__ . '/../controllers/EvaluacionProveedorController.php';
        $controller = new EvaluacionProveedorController();
        $controller->obtenerPlantilla($_GET['id'] ?? 0);
        exit;

    // Utilidades
    case 'listar_sedes':
        require_once __DIR__ . '/../controllers/SedeController.php';
        $controller = new SedeController();
        $controller->index();
        exit;
}

/**
 * FUNCIONES DE REPORTES
 */

/**
 * Obtener lista de empleados
 */
function obtenerEmpleados() {
    try {
        $db = $GLOBALS['db'];
        if (!$db) {
            echo json_encode(['success' => false, 'error' => 'Error de conexión a la base de datos']);
            return;
        }
        
        // Verificar sesión y permisos
        if (session_status() === PHP_SESSION_NONE) session_start();
        $perfil_usuario = $_SESSION['usuario_perfil'] ?? '';
        $usuario_id = $_SESSION['usuario_id'] ?? '';
        
        // Filtrar empleados según el perfil del usuario
        if ($perfil_usuario === 'admin') {
            // Admin ve todos los empleados
            $query = "SELECT id, nombre, correo FROM usuarios WHERE perfil = 'empleado' AND estado = 1 ORDER BY nombre";
            $result = $db->query($query);
        } else if (in_array($perfil_usuario, ['supervisor', 'consejo'])) {
            // Obtener las sedes asignadas al supervisor (separadas por comas)
            $stmt = $db->prepare("SELECT sede FROM usuarios WHERE id = ?");
            $stmt->bind_param('i', $usuario_id);
            $stmt->execute();
            $result_supervisor = $stmt->get_result();
            $supervisor_data = $result_supervisor->fetch_assoc();
            
            if (!$supervisor_data || !$supervisor_data['sede']) {
                echo json_encode(['success' => true, 'empleados' => [], 'debug' => ['message' => 'Sin sedes asignadas']]);
                return;
            }
            
            // Convertir las sedes separadas por comas en array
            $sedes_supervisor = explode(',', $supervisor_data['sede']);
            $sedes_supervisor = array_map('trim', $sedes_supervisor);
            $sedes_supervisor = array_filter($sedes_supervisor);
            
            if (empty($sedes_supervisor)) {
                echo json_encode(['success' => true, 'empleados' => [], 'debug' => ['message' => 'Sedes vacías']]);
                return;
            }
            
            // Supervisor ve empleados de sus sedes asignadas
            $sedes_placeholders = str_repeat('?,', count($sedes_supervisor) - 1) . '?';
            $query = "SELECT id, nombre, correo FROM usuarios WHERE perfil = 'empleado' AND estado = 1 AND sede IN ($sedes_placeholders) ORDER BY nombre";
            $stmt = $db->prepare($query);
            $stmt->bind_param(str_repeat('s', count($sedes_supervisor)), ...$sedes_supervisor);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            echo json_encode(['success' => false, 'error' => 'Sin permisos para acceder a empleados']);
            return;
        }
        
        if (!$result) {
            echo json_encode(['success' => false, 'error' => 'Error en consulta: ' . $db->error]);
            return;
        }
        
        $empleados = [];
        while ($row = $result->fetch_assoc()) {
            $empleados[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'empleados' => $empleados,
            'debug' => [
                'total' => count($empleados),
                'perfil' => $perfil_usuario,
                'sedes_asignadas' => isset($sedes_supervisor) ? implode(',', $sedes_supervisor) : 'N/A'
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Error al obtener empleados: ' . $e->getMessage()]);
    }
}

/**
 * Generar reporte por empleado
 */
function generarReporteEmpleado() {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $empleado = $input['empleado'] ?? '';
        $fechaInicio = $input['fechaInicio'] ?? '';
        $fechaFin = $input['fechaFin'] ?? '';
        
        if (empty($empleado) || empty($fechaInicio) || empty($fechaFin)) {
            echo json_encode(['success' => false, 'error' => 'Parámetros incompletos']);
            return;
        }
        
        $db = $GLOBALS['db'];
        if (!$db) {
            echo json_encode(['success' => false, 'error' => 'Error de conexión a la base de datos']);
            return;
        }
        
        // Construir consulta usando historial_tareas con JOINs a usuarios y tareas
        $query = "SELECT 
                    ht.id,
                    ht.estado,
                    ht.fecha_inicio,
                    ht.fecha_fin,
                    ht.periodo,
                    ht.observaciones,
                    ht.observaciones_finales,
                    ht.urldoc,
                    ht.fecha_registro,
                    u.nombre as empleado_nombre,
                    t.gestion,
                    t.dependencia,
                    t.contenido
                  FROM historial_tareas ht
                  LEFT JOIN usuarios u ON ht.empleado_id = u.id 
                  LEFT JOIN tareas t ON ht.tarea_id = t.id
                  WHERE u.nombre = ? AND DATE(ht.fecha_registro) BETWEEN ? AND ?
                  ORDER BY ht.fecha_registro DESC";
        
        $stmt = $db->prepare($query);
        if (!$stmt) {
            echo json_encode(['success' => false, 'error' => 'Error en la consulta de base de datos: ' . $db->error]);
            return;
        }
        
        $stmt->bind_param('sss', $empleado, $fechaInicio, $fechaFin);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $actividades = [];
        $estadisticas = ['Asignado' => 0, 'Iniciada' => 0, 'Finalizada' => 0];
        
        while ($row = $result->fetch_assoc()) {
            $actividades[] = [
                'id' => $row['id'],
                'gestion' => $row['gestion'] ?? 'Sin gestión',
                'dependencia' => $row['dependencia'] ?? 'Sin dependencia',
                'contenido' => $row['contenido'] ?? 'Sin contenido',
                'estado' => $row['estado'] ?? 'Asignado',
                'fecha_creacion' => $row['fecha_registro'],
                'fecha_inicio' => $row['fecha_inicio'],
                'fecha_fin' => $row['fecha_fin'],
                'periodo' => $row['periodo'],
                'observaciones' => $row['observaciones'],
                'observaciones_finales' => $row['observaciones_finales'],
                'urldoc' => $row['urldoc']
            ];
            
            $estado = $row['estado'] ?? 'Asignado';
            if (isset($estadisticas[$estado])) {
                $estadisticas[$estado]++;
            }
        }
        
        echo json_encode([
            'success' => true,
            'actividades' => $actividades,
            'estadisticas' => $estadisticas,
            'debug' => [
                'empleado' => $empleado,
                'fechaInicio' => $fechaInicio,
                'fechaFin' => $fechaFin,
                'total' => count($actividades)
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Error al generar reporte por empleado: ' . $e->getMessage()]);
    }
}

/**
 * Generar reporte general
 */
function generarReporteGeneral() {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $fechaInicio = $input['fechaInicio'] ?? '';
        $fechaFin = $input['fechaFin'] ?? '';
        
        if (empty($fechaInicio) || empty($fechaFin)) {
            echo json_encode(['success' => false, 'error' => 'Parámetros incompletos']);
            return;
        }
        
        $db = $GLOBALS['db'];
        if (!$db) {
            echo json_encode(['success' => false, 'error' => 'Error de conexión a la base de datos']);
            return;
        }
        
        // Construir consulta usando historial_tareas con JOINs a usuarios y tareas
        $query = "SELECT 
                    ht.id,
                    ht.estado,
                    ht.fecha_inicio,
                    ht.fecha_fin,
                    ht.periodo,
                    ht.observaciones,
                    ht.observaciones_finales,
                    ht.urldoc,
                    ht.fecha_registro,
                    u.nombre as empleado,
                    t.gestion,
                    t.dependencia,
                    t.contenido
                  FROM historial_tareas ht
                  LEFT JOIN usuarios u ON ht.empleado_id = u.id 
                  LEFT JOIN tareas t ON ht.tarea_id = t.id
                  WHERE DATE(ht.fecha_registro) BETWEEN ? AND ?
                  ORDER BY ht.fecha_registro DESC";
        
        $stmt = $db->prepare($query);
        if (!$stmt) {
            echo json_encode(['success' => false, 'error' => 'Error en la consulta de base de datos: ' . $db->error]);
            return;
        }
        
        $stmt->bind_param('ss', $fechaInicio, $fechaFin);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $actividades = [];
        $estadisticas = ['Asignado' => 0, 'Iniciada' => 0, 'Finalizada' => 0];
        
        while ($row = $result->fetch_assoc()) {
            $actividades[] = [
                'id' => $row['id'],
                'empleado' => $row['empleado'] ?? 'Sin asignar',
                'gestion' => $row['gestion'] ?? 'Sin gestión',
                'dependencia' => $row['dependencia'] ?? 'Sin dependencia',
                'contenido' => $row['contenido'] ?? 'Sin contenido',
                'estado' => $row['estado'] ?? 'Asignado',
                'fecha_creacion' => $row['fecha_registro'],
                'fecha_inicio' => $row['fecha_inicio'],
                'fecha_fin' => $row['fecha_fin'],
                'periodo' => $row['periodo']
            ];
            
            $estado = $row['estado'] ?? 'Asignado';
            if (isset($estadisticas[$estado])) {
                $estadisticas[$estado]++;
            }
        }
        
        echo json_encode([
            'success' => true,
            'actividades' => $actividades,
            'estadisticas' => $estadisticas,
            'debug' => [
                'fechaInicio' => $fechaInicio,
                'fechaFin' => $fechaFin,
                'total' => count($actividades)
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Error al generar reporte general: ' . $e->getMessage()]);
    }
}

/**
 * Generar reporte por fecha/estado
 */
function generarReporteFecha() {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $fechaInicio = $input['fechaInicio'] ?? '';
        $fechaFin = $input['fechaFin'] ?? '';
        $estado = $input['estado'] ?? '';
        
        if (empty($fechaInicio) || empty($fechaFin)) {
            echo json_encode(['success' => false, 'error' => 'Parámetros incompletos']);
            return;
        }
        
        $db = $GLOBALS['db'];
        if (!$db) {
            echo json_encode(['success' => false, 'error' => 'Error de conexión a la base de datos']);
            return;
        }
        
        // Construir consulta usando historial_tareas con JOINs a usuarios y tareas
        $query = "SELECT 
                    ht.id,
                    ht.estado,
                    ht.fecha_inicio,
                    ht.fecha_fin,
                    ht.periodo,
                    ht.observaciones,
                    ht.observaciones_finales,
                    ht.urldoc,
                    ht.fecha_registro,
                    u.nombre as empleado,
                    t.gestion,
                    t.dependencia,
                    t.contenido
                  FROM historial_tareas ht
                  LEFT JOIN usuarios u ON ht.empleado_id = u.id 
                  LEFT JOIN tareas t ON ht.tarea_id = t.id
                  WHERE DATE(ht.fecha_registro) BETWEEN ? AND ?";
        
        $params = [$fechaInicio, $fechaFin];
        $types = 'ss';
        
        if (!empty($estado)) {
            $query .= " AND ht.estado = ?";
            $params[] = $estado;
            $types .= 's';
        }
        
        $query .= " ORDER BY ht.fecha_registro DESC";
        
        $stmt = $db->prepare($query);
        if (!$stmt) {
            echo json_encode(['success' => false, 'error' => 'Error en la consulta de base de datos: ' . $db->error]);
            return;
        }
        
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $actividades = [];
        $estadisticas = ['Asignado' => 0, 'Iniciada' => 0, 'Finalizada' => 0];
        
        while ($row = $result->fetch_assoc()) {
            $actividades[] = [
                'id' => $row['id'],
                'empleado' => $row['empleado'] ?? 'Sin asignar',
                'gestion' => $row['gestion'] ?? 'Sin gestión',
                'dependencia' => $row['dependencia'] ?? 'Sin dependencia',
                'contenido' => $row['contenido'] ?? 'Sin contenido',
                'estado' => $row['estado'] ?? 'Asignado',
                'fecha_creacion' => $row['fecha_registro'],
                'fecha_inicio' => $row['fecha_inicio'],
                'fecha_fin' => $row['fecha_fin'],
                'periodo' => $row['periodo']
            ];
            
            $estadoRow = $row['estado'] ?? 'Asignado';
            if (isset($estadisticas[$estadoRow])) {
                $estadisticas[$estadoRow]++;
            }
        }
        
        echo json_encode([
            'success' => true,
            'actividades' => $actividades,
            'estadisticas' => $estadisticas,
            'debug' => [
                'fechaInicio' => $fechaInicio,
                'fechaFin' => $fechaFin,
                'estado' => $estado,
                'total' => count($actividades)
            ]
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Error al generar reporte por fecha: ' . $e->getMessage()]);
    }
}

/**
 * Obtener detalle de una actividad específica
 */
function obtenerDetalleActividad() {
    try {
        $id = $_GET['id'] ?? 0;
        
        if (empty($id)) {
            echo json_encode(['success' => false, 'error' => 'ID de actividad requerido']);
            return;
        }
        
        $db = $GLOBALS['db'];
        if (!$db) {
            echo json_encode(['success' => false, 'error' => 'Error de conexión a la base de datos']);
            return;
        }
        
        // Buscar primero en historial_tareas
        $query = "SELECT 
                    ht.id,
                    ht.estado,
                    ht.fecha_inicio,
                    ht.fecha_fin,
                    ht.periodo,
                    ht.observaciones,
                    ht.observaciones_finales,
                    ht.urldoc,
                    ht.fecha_registro,
                    u.nombre as empleado,
                    t.gestion,
                    t.dependencia,
                    t.contenido
                  FROM historial_tareas ht
                  LEFT JOIN usuarios u ON ht.empleado_id = u.id 
                  LEFT JOIN tareas t ON ht.tarea_id = t.id
                  WHERE ht.id = ?";
        
        $stmt = $db->prepare($query);
        if (!$stmt) {
            echo json_encode(['success' => false, 'error' => 'Error en la consulta de base de datos: ' . $db->error]);
            return;
        }
        
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($row = $result->fetch_assoc()) {
            echo json_encode([
                'success' => true,
                'actividad' => [
                    'id' => $row['id'],
                    'empleado' => $row['empleado'] ?? 'Sin asignar',
                    'gestion' => $row['gestion'] ?? 'Sin gestión',
                    'dependencia' => $row['dependencia'] ?? 'Sin dependencia',
                    'contenido' => $row['contenido'] ?? 'Sin contenido',
                    'estado' => $row['estado'] ?? 'Asignado',
                    'fecha_creacion' => $row['fecha_registro'] ?? '',
                    'fecha_actualizacion' => $row['fecha_registro'] ?? '',
                    'fecha_inicio' => $row['fecha_inicio'] ?? '',
                    'fecha_fin' => $row['fecha_fin'] ?? '',
                    'periodo' => $row['periodo'] ?? '',
                    'observaciones' => $row['observaciones'] ?? '',
                    'observaciones_finales' => $row['observaciones_finales'] ?? '',
                    'urldoc' => $row['urldoc'] ?? ''
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Actividad no encontrada']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Error al obtener detalle de actividad: ' . $e->getMessage()]);
    }
}
