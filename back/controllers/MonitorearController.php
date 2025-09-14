<?php
require_once __DIR__ . '/../config/database.php';
if (session_status() === PHP_SESSION_NONE) session_start();

class MonitorearController {
    // Listar empleados activos con perfil empleado
    public function empleados() {
        header('Content-Type: application/json');
        
        $perfil_usuario = $_SESSION['usuario_perfil'] ?? '';
        $usuario_id = $_SESSION['usuario_id'] ?? '';
        
        // Filtrar empleados según el perfil del usuario
        if ($perfil_usuario === 'admin') {
            // Admin ve todos los empleados
            $result = $GLOBALS['db']->query("SELECT id, nombre FROM usuarios WHERE perfil='empleado' AND estado=1 ORDER BY nombre");
        } else if (in_array($perfil_usuario, ['supervisor', 'consejo'])) {
            // Obtener las sedes asignadas al supervisor (separadas por comas)
            $stmt = $GLOBALS['db']->prepare("SELECT sede FROM usuarios WHERE id = ?");
            $stmt->bind_param('i', $usuario_id);
            $stmt->execute();
            $result_supervisor = $stmt->get_result();
            $supervisor_data = $result_supervisor->fetch_assoc();
            
            if (!$supervisor_data || !$supervisor_data['sede']) {
                // Sin sedes asignadas, retornar array vacío
                echo json_encode([]);
                return;
            }
            
            // Convertir las sedes separadas por comas en array
            $sedes_supervisor = explode(',', $supervisor_data['sede']);
            $sedes_supervisor = array_map('trim', $sedes_supervisor); // Limpiar espacios
            $sedes_supervisor = array_filter($sedes_supervisor); // Remover elementos vacíos
            
            if (empty($sedes_supervisor)) {
                echo json_encode([]);
                return;
            }
            
            // Supervisor ve empleados de sus sedes asignadas
            $sedes_placeholders = str_repeat('?,', count($sedes_supervisor) - 1) . '?';
            $stmt = $GLOBALS['db']->prepare("SELECT id, nombre FROM usuarios WHERE perfil='empleado' AND estado=1 AND sede IN ($sedes_placeholders) ORDER BY nombre");
            $stmt->bind_param(str_repeat('s', count($sedes_supervisor)), ...$sedes_supervisor);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            // Sin permisos, retornar array vacío
            echo json_encode([]);
            return;
        }
        
        $empleados = [];
        while ($row = $result->fetch_assoc()) $empleados[] = $row;
        echo json_encode($empleados);
    }

    // Listar tareas activas de un empleado con tiempo restante visual
    public function tareasPorEmpleado($empleado_id) {
        header('Content-Type: application/json');
        $empleado_id = intval($empleado_id);
        $sql = "SELECT ta.*, t.gestion, t.dependencia, t.descripcion, t.periodo as periodo_texto, t.estado as estado_tarea, t.id as tarea_id
                FROM tareas_activas ta
                JOIN tareas t ON ta.tarea_id = t.id
                WHERE ta.empleado_id = $empleado_id";
        $result = $GLOBALS['db']->query($sql);
        $tareas = [];
        $now = time();
        while ($row = $result->fetch_assoc()) {
            // Calcular tiempo restante inteligente
            $fechaFin = $row['fecha_fin'];
            $periodoTexto = strtolower($row['periodo_texto'] ?? '');
            
            // Para tareas diarias, calcular hasta medianoche del día siguiente
            if ($periodoTexto === 'diario') {
                // Siempre calcular desde hoy hasta medianoche de mañana
                $mananaMedianoche = strtotime('tomorrow 00:00:00');
                $tiempoRestante = max(0, $mananaMedianoche - $now);
                // Limitar a máximo 24 horas (86400 segundos) para tareas diarias
                $tiempoRestante = min($tiempoRestante, 86400);
            } else {
                // Para otros períodos, calcular hasta el final del día especificado
                $finTarea = strtotime($fechaFin . ' 23:59:59');
                $tiempoRestante = max(0, $finTarea - $now);
            }
            
            $tareas[] = [
                'id' => intval($row['id']), // ID de la tarea activa para eliminación
                'gestion' => $row['gestion'],
                'dependencia' => $row['dependencia'],
                'descripcion' => $row['descripcion'],
                'estado' => $row['estado'],
                'tiempoRestante' => $tiempoRestante,
                'observaciones' => $row['observaciones'] ?? '',
                'urldoc' => $row['urldoc'] ?? '',
                'revisado' => isset($row['revisado']) ? (int)$row['revisado'] : 0,
                'verificado' => isset($row['verificado']) ? (int)$row['verificado'] : 0
            ];
        }
        echo json_encode($tareas);
    }

    // Eliminar tarea asignada
    public function eliminarTarea($tarea_activa_id) {
        header('Content-Type: application/json');
        $tarea_activa_id = intval($tarea_activa_id);
        
        // Verificar que la tarea existe y pertenece a un empleado del supervisor
        $perfil_usuario = $_SESSION['usuario_perfil'] ?? '';
        $sede_usuario = $_SESSION['usuario_sede'] ?? '';
        
        if (in_array($perfil_usuario, ['supervisor', 'consejo']) && !empty($sede_usuario)) {
            // Obtener el ID de la sede del usuario
            $stmt = $GLOBALS['db']->prepare("SELECT id FROM sedes WHERE nombre = ?");
            $stmt->bind_param('s', $sede_usuario);
            $stmt->execute();
            $result = $stmt->get_result();
            $sede_data = $result->fetch_assoc();
            $sede_id = $sede_data['id'] ?? null;
            
            if ($sede_id) {
                // Verificar que la tarea pertenece a un empleado de la sede del supervisor
                $stmt = $GLOBALS['db']->prepare("
                    SELECT ta.id 
                    FROM tareas_activas ta 
                    JOIN usuarios u ON ta.empleado_id = u.id 
                    WHERE ta.id = ? AND u.sede = ?
                ");
                $stmt->bind_param('ii', $tarea_activa_id, $sede_id);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows === 0) {
                    echo json_encode(['success' => false, 'error' => 'No tiene permisos para eliminar esta tarea']);
                    return;
                }
            }
        }
        
        // Eliminar la tarea activa
        $stmt = $GLOBALS['db']->prepare("DELETE FROM tareas_activas WHERE id = ?");
        $stmt->bind_param('i', $tarea_activa_id);
        $success = $stmt->execute();
        
        if ($success) {
            echo json_encode(['success' => true, 'message' => 'Tarea eliminada correctamente']);
        } else {
            echo json_encode(['success' => false, 'error' => 'Error al eliminar la tarea']);
        }
    }

    /**
     * Actualizar flags revisado / verificado en tarea activa
     */
    public function actualizarFlags($tarea_activa_id) {
        header('Content-Type: application/json');
        $tarea_activa_id = intval($tarea_activa_id);

        // Validar autenticación
        if (session_status() === PHP_SESSION_NONE) session_start();
        if (!isset($_SESSION['usuario_id'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'No autorizado']);
            return;
        }

        $perfil_usuario = $_SESSION['usuario_perfil'] ?? '';
        if (!in_array($perfil_usuario, ['admin', 'supervisor', 'consejo'])) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Sin permisos']);
            return;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Body inválido']);
            return;
        }

        $setParts = [];
        $params = [];
        $types = '';

        $hasRevisado = array_key_exists('revisado', $input);
        $hasVerificado = array_key_exists('verificado', $input);

        if (!$hasRevisado && !$hasVerificado) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Sin campos a actualizar']);
            return;
        }

        $revisado = null; $verificado = null;
        if ($hasRevisado) {
            $revisado = (int)!!$input['revisado'];
            $setParts[] = 'revisado = ?';
            $params[] = $revisado; $types .= 'i';
        }
        if ($hasVerificado) {
            $verificado = (int)!!$input['verificado'];
            $setParts[] = 'verificado = ?';
            $params[] = $verificado; $types .= 'i';
        }

        // Regla: verificado solo si revisado = 1
        if ($hasVerificado) {
            if ($verificado === 1) {
                // Necesitamos saber si estamos seteando revisado a 1 en esta misma petición o ya lo estaba
                if ($hasRevisado && $revisado === 0) {
                    http_response_code(422);
                    echo json_encode(['success' => false, 'error' => 'No se puede verificar si no está revisado']);
                    return;
                }
                if (!$hasRevisado) {
                    // Consultar valor actual de revisado
                    $stmtChk = $GLOBALS['db']->prepare('SELECT revisado FROM tareas_activas WHERE id = ?');
                    $stmtChk->bind_param('i', $tarea_activa_id);
                    $stmtChk->execute();
                    $resChk = $stmtChk->get_result();
                    $rowChk = $resChk ? $resChk->fetch_assoc() : null;
                    if (!$rowChk || (int)$rowChk['revisado'] !== 1) {
                        http_response_code(422);
                        echo json_encode(['success' => false, 'error' => 'Tarea no revisada aún']);
                        return;
                    }
                }
            } else if ($verificado === 0 && !$hasRevisado) {
                // Permite limpiar verificado independientemente; no acción extra
            }
        }

        // Si se desmarca revisado, forzar verificado = 0
        if ($hasRevisado && $revisado === 0) {
            // Si no venía verificado explícito añadimos reset
            if (!$hasVerificado) {
                $setParts[] = 'verificado = ?';
                $params[] = 0; $types .= 'i';
                $verificado = 0;
            } else {
                $verificado = 0; // aseguramos en memoria
            }
        }

        // Verificación de visibilidad para supervisor / consejo: debe pertenecer a su(s) sede(s)
        if (in_array($perfil_usuario, ['supervisor', 'consejo'])) {
            $usuario_id = (int)($_SESSION['usuario_id'] ?? 0);
            $stmtVis = $GLOBALS['db']->prepare('SELECT u.sede FROM tareas_activas ta JOIN usuarios u ON ta.empleado_id = u.id WHERE ta.id = ?');
            $stmtVis->bind_param('i', $tarea_activa_id);
            $stmtVis->execute();
            $resVis = $stmtVis->get_result();
            $rowVis = $resVis ? $resVis->fetch_assoc() : null;
            if (!$rowVis) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Tarea no encontrada']);
                return;
            }
            // Obtener sedes del supervisor
            $stmtSup = $GLOBALS['db']->prepare('SELECT sede FROM usuarios WHERE id = ?');
            $stmtSup->bind_param('i', $usuario_id);
            $stmtSup->execute();
            $resSup = $stmtSup->get_result();
            $rowSup = $resSup ? $resSup->fetch_assoc() : null;
            $sedesSupervisor = $rowSup && $rowSup['sede'] ? array_filter(array_map('trim', explode(',', $rowSup['sede']))) : [];
            if (!in_array($rowVis['sede'], $sedesSupervisor)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'No tiene visibilidad sobre esta tarea']);
                return;
            }
        }

        if (empty($setParts)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Nada que actualizar']);
            return;
        }

        $sql = 'UPDATE tareas_activas SET ' . implode(', ', $setParts) . ' WHERE id = ?';
        $stmt = $GLOBALS['db']->prepare($sql);
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Error preparando consulta']);
            return;
        }
        $typesAll = $types . 'i';
        $params[] = $tarea_activa_id;
        $stmt->bind_param($typesAll, ...$params);
        if (!$stmt->execute()) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Error al actualizar']);
            return;
        }

        // Obtener valores actuales para respuesta
        $stmtSel = $GLOBALS['db']->prepare('SELECT revisado, verificado FROM tareas_activas WHERE id = ?');
        $stmtSel->bind_param('i', $tarea_activa_id);
        $stmtSel->execute();
        $resSel = $stmtSel->get_result();
        $rowFinal = $resSel ? $resSel->fetch_assoc() : ['revisado' => $revisado, 'verificado' => $verificado];

        echo json_encode([
            'success' => true,
            'id' => $tarea_activa_id,
            'revisado' => (int)$rowFinal['revisado'],
            'verificado' => (int)$rowFinal['verificado']
        ]);
    }
}
