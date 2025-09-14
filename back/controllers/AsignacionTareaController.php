<?php
require_once __DIR__ . '/../config/database.php';
if (session_status() === PHP_SESSION_NONE) session_start();

class AsignacionTareaController {
    // Listar empleados activos con perfil empleado
    public function empleados() {
        header('Content-Type: application/json');
        
        $perfil_usuario = $_SESSION['usuario_perfil'] ?? '';
        $usuario_id = $_SESSION['usuario_id'] ?? '';
        
        // Filtrar empleados según el perfil del usuario
        if ($perfil_usuario === 'admin') {
            // Admin ve todos los empleados
            $result = $GLOBALS['db']->query("SELECT id, nombre, sede FROM usuarios WHERE perfil='empleado' AND estado=1 ORDER BY nombre");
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
            $stmt = $GLOBALS['db']->prepare("SELECT id, nombre, sede FROM usuarios WHERE perfil='empleado' AND estado=1 AND sede IN ($sedes_placeholders) ORDER BY nombre");
            $stmt->bind_param(str_repeat('s', count($sedes_supervisor)), ...$sedes_supervisor);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            // Sin permisos, retornar array vacío
            echo json_encode([]);
            return;
        }
        
        $empleados = [];
        while ($row = $result->fetch_assoc()) {
            // Obtener nombre de la sede
            $sede_nombre = '';
            if ($row['sede']) {
                $stmt_sede = $GLOBALS['db']->prepare("SELECT nombre FROM sedes WHERE id = ?");
                $stmt_sede->bind_param('i', $row['sede']);
                $stmt_sede->execute();
                $sede_result = $stmt_sede->get_result();
                $sede_data = $sede_result->fetch_assoc();
                $sede_nombre = $sede_data['nombre'] ?? '';
            }
            
            $empleados[] = [
                'id' => $row['id'],
                'nombre' => $row['nombre'],
                'sede' => $sede_nombre
            ];
        }
        
        echo json_encode($empleados);
    }

    // Listar tareas activas (estado=1)
    public function tareasActivas() {
        header('Content-Type: application/json');
        $result = $GLOBALS['db']->query("SELECT * FROM tareas WHERE estado=1");
        $tareas = [];
        while ($row = $result->fetch_assoc()) $tareas[] = $row;
        echo json_encode($tareas);
    }

    // Ver detalles de tarea
    public function detalleTarea($id) {
        header('Content-Type: application/json');
        $id = intval($id);
        $result = $GLOBALS['db']->query("SELECT * FROM tareas WHERE id=$id");
        $tarea = $result ? $result->fetch_assoc() : null;
        echo json_encode($tarea);
    }

    // Asignar tarea a empleado
    public function asignar() {
        header('Content-Type: application/json');
        $data = json_decode(file_get_contents('php://input'), true);
        $tarea_id = intval($data['tarea_id']);
        $empleado_id = intval($data['empleado_id']);
        $fecha_inicio = $this->sanitize($data['fecha_inicio'] ?? '');
        if (!$fecha_inicio || !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$fecha_inicio)) {
            $fecha_inicio = (new DateTime('today'))->format('Y-m-d');
        }
        $asignador_id = isset($_SESSION['usuario_id']) ? intval($_SESSION['usuario_id']) : 1;
        
        // Obtener el periodo de la tarea desde la tabla tareas
        $stmt_tarea = $GLOBALS['db']->prepare("SELECT periodo FROM tareas WHERE id = ?");
        $stmt_tarea->bind_param('i', $tarea_id);
        $stmt_tarea->execute();
        $result_tarea = $stmt_tarea->get_result();
        $tarea_data = $result_tarea->fetch_assoc();
        
        if (!$tarea_data) {
            echo json_encode(['success' => false, 'error' => 'Tarea no encontrada']);
            return;
        }
        
    // periodo en tabla tareas es textual (diario, semanal, etc.) => mapear a días
    $periodo_texto = $tarea_data['periodo'];
    $periodo = $this->mapPeriodoTextoADias($periodo_texto);
    // Calcular fecha_fin inclusiva (inicio + (dias-1))
    $fecha_fin = (new DateTime($fecha_inicio))->add(new DateInterval('P'.($periodo>0?$periodo-1:0).'D'))->format('Y-m-d');
        
        // Verificar si ya existe esta tarea asignada al empleado
        $stmt = $GLOBALS['db']->prepare("SELECT id FROM tareas_activas WHERE tarea_id = ? AND empleado_id = ?");
        $stmt->bind_param('ii', $tarea_id, $empleado_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            echo json_encode(['success' => false, 'error' => 'Esta tarea ya está asignada al empleado']);
            return;
        }
        
    // Insertar con fecha_fin definida y periodo numérico
    $sql = "INSERT INTO tareas_activas (tarea_id, empleado_id, asignador_id, estado, fecha_inicio, fecha_fin, periodo, fecha_asignacion) VALUES ($tarea_id, $empleado_id, $asignador_id, 'Asignado', '$fecha_inicio', '$fecha_fin', $periodo, NOW())";
        $ok = $GLOBALS['db']->query($sql);
        echo json_encode(['success' => $ok]);
    }

    // Asignar todas las tareas a un empleado (solo las no asignadas)
    public function asignarTodas() {
        header('Content-Type: application/json');
        $data = json_decode(file_get_contents('php://input'), true);
        $asignaciones = $data['asignaciones'] ?? [];
        
        if (empty($asignaciones)) {
            echo json_encode(['success' => false, 'error' => 'No hay asignaciones para procesar']);
            return;
        }

        $asignador_id = isset($_SESSION['usuario_id']) ? intval($_SESSION['usuario_id']) : 1;
        $total = count($asignaciones);
        $asignadas = 0;
        $duplicadas = 0;
        
        foreach ($asignaciones as $asignacion) {
            $tarea_id = intval($asignacion['tarea_id']);
            $empleado_id = intval($asignacion['empleado_id']);
            $fecha_inicio = $this->sanitize($asignacion['fecha_inicio'] ?? '');
            if (!$fecha_inicio || !preg_match('/^\\d{4}-\\d{2}-\\d{2}$/',$fecha_inicio)) {
                $fecha_inicio = (new DateTime('today'))->format('Y-m-d');
            }
            
            // Obtener el periodo de la tarea desde la tabla tareas
            $stmt_tarea = $GLOBALS['db']->prepare("SELECT periodo FROM tareas WHERE id = ?");
            $stmt_tarea->bind_param('i', $tarea_id);
            $stmt_tarea->execute();
            $result_tarea = $stmt_tarea->get_result();
            $tarea_data = $result_tarea->fetch_assoc();
            
            if (!$tarea_data) {
                continue; // Saltar si la tarea no existe
            }
            
            $periodo_texto = $tarea_data['periodo'];
            $periodo = $this->mapPeriodoTextoADias($periodo_texto);
            $fecha_fin = (new DateTime($fecha_inicio))->add(new DateInterval('P'.($periodo>0?$periodo-1:0).'D'))->format('Y-m-d');
            
            // Verificar si ya existe esta tarea asignada al empleado
            $stmt = $GLOBALS['db']->prepare("SELECT id FROM tareas_activas WHERE tarea_id = ? AND empleado_id = ?");
            $stmt->bind_param('ii', $tarea_id, $empleado_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                $duplicadas++;
                continue; // Saltar esta asignación, ya existe
            }
            
            // Insertar con fecha_fin calculada
            $sql = "INSERT INTO tareas_activas (tarea_id, empleado_id, asignador_id, estado, fecha_inicio, fecha_fin, periodo, fecha_asignacion) VALUES ($tarea_id, $empleado_id, $asignador_id, 'Asignado', '$fecha_inicio', '$fecha_fin', $periodo, NOW())";
            
            if ($GLOBALS['db']->query($sql)) {
                $asignadas++;
            }
        }
        
        echo json_encode([
            'success' => true,
            'total' => $total,
            'asignadas' => $asignadas,
            'duplicadas' => $duplicadas,
            'message' => "Se asignaron $asignadas nuevas tareas de $total. Se omitieron $duplicadas tareas ya asignadas."
        ]);
    }

    // Asignar a todos los empleados según perfil del usuario
    public function asignarATodosLosEmpleados() {
        header('Content-Type: application/json');
        $data = json_decode(file_get_contents('php://input'), true);
        $tarea_id = isset($data['tarea_id']) ? intval($data['tarea_id']) : null;
        $fecha_inicio = $this->sanitize($data['fecha_inicio']);
        $todas_las_tareas = $data['todas_las_tareas'] ?? false;
        
        $perfil_usuario = $_SESSION['usuario_perfil'] ?? '';
        $usuario_id = $_SESSION['usuario_id'] ?? '';
        $asignador_id = intval($usuario_id);
        
        // Obtener empleados según el perfil del usuario
        $empleados = [];
        if ($perfil_usuario === 'admin') {
            // Admin: todos los empleados
            $result = $GLOBALS['db']->query("SELECT id, nombre FROM usuarios WHERE perfil='empleado' AND estado=1");
            while ($row = $result->fetch_assoc()) {
                $empleados[] = $row;
            }
        } else if (in_array($perfil_usuario, ['supervisor', 'consejo'])) {
            // Obtener las sedes asignadas al supervisor (separadas por comas)
            $stmt = $GLOBALS['db']->prepare("SELECT sede FROM usuarios WHERE id = ?");
            $stmt->bind_param('i', $usuario_id);
            $stmt->execute();
            $result_supervisor = $stmt->get_result();
            $supervisor_data = $result_supervisor->fetch_assoc();
            
            if ($supervisor_data && $supervisor_data['sede']) {
                // Convertir las sedes separadas por comas en array
                $sedes_supervisor = explode(',', $supervisor_data['sede']);
                $sedes_supervisor = array_map('trim', $sedes_supervisor);
                $sedes_supervisor = array_filter($sedes_supervisor);
                
                if (!empty($sedes_supervisor)) {
                    // Supervisor: empleados de sus sedes asignadas
                    $sedes_placeholders = str_repeat('?,', count($sedes_supervisor) - 1) . '?';
                    $stmt = $GLOBALS['db']->prepare("
                        SELECT u.id, u.nombre 
                        FROM usuarios u 
                        WHERE u.perfil='empleado' AND u.estado=1 AND u.sede IN ($sedes_placeholders)
                    ");
                    $stmt->bind_param(str_repeat('s', count($sedes_supervisor)), ...$sedes_supervisor);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    while ($row = $result->fetch_assoc()) {
                        $empleados[] = $row;
                    }
                }
            }
        } else {
            echo json_encode(['success' => false, 'error' => 'No tiene permisos para asignar tareas']);
            return;
        }
        
        if (empty($empleados)) {
            echo json_encode(['success' => false, 'error' => 'No se encontraron empleados para asignar']);
            return;
        }
        
        $total_empleados = count($empleados);
        $asignaciones_exitosas = 0;
        $asignaciones_duplicadas = 0;
        
        if ($todas_las_tareas) {
            // Asignar todas las tareas activas a todos los empleados
            $result_tareas = $GLOBALS['db']->query("SELECT id, periodo FROM tareas WHERE activo=1");
            $tareas = [];
            while ($row = $result_tareas->fetch_assoc()) {
                $tareas[] = $row;
            }
            
            foreach ($empleados as $empleado) {
                foreach ($tareas as $tarea) {
                    // Verificar si ya existe esta tarea asignada al empleado
                    $stmt = $GLOBALS['db']->prepare("SELECT id FROM tareas_activas WHERE tarea_id = ? AND empleado_id = ?");
                    $stmt->bind_param('ii', $tarea['id'], $empleado['id']);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    
                    if ($result->num_rows > 0) {
                        $asignaciones_duplicadas++;
                        continue;
                    }
                    
                    $periodo_texto = $tarea['periodo'];
                    $periodo = $this->mapPeriodoTextoADias($periodo_texto);
                    $fecha_fin_calc = (new DateTime($fecha_inicio))->add(new DateInterval('P'.($periodo>0?$periodo-1:0).'D'))->format('Y-m-d');
                    $sql = "INSERT INTO tareas_activas (tarea_id, empleado_id, asignador_id, estado, fecha_inicio, fecha_fin, periodo, fecha_asignacion) VALUES (?, ?, ?, 'Asignado', ?, ?, ?, NOW())";
                    $stmt = $GLOBALS['db']->prepare($sql);
                    $stmt->bind_param('iiissi', $tarea['id'], $empleado['id'], $asignador_id, $fecha_inicio, $fecha_fin_calc, $periodo);
                    
                    if ($stmt->execute()) {
                        $asignaciones_exitosas++;
                    }
                }
            }
            
            $total_posibles = count($tareas) * $total_empleados;
            echo json_encode([
                'success' => true,
                'empleados' => $total_empleados,
                'asignaciones_exitosas' => $asignaciones_exitosas,
                'asignaciones_duplicadas' => $asignaciones_duplicadas,
                'total_posibles' => $total_posibles,
                'message' => "Se asignaron $asignaciones_exitosas tareas a $total_empleados empleados. Se omitieron $asignaciones_duplicadas asignaciones duplicadas."
            ]);
            
        } else {
            // Asignar una tarea específica a todos los empleados
            // Obtener el periodo de la tarea
            $stmt_tarea = $GLOBALS['db']->prepare("SELECT periodo FROM tareas WHERE id = ?");
            $stmt_tarea->bind_param('i', $tarea_id);
            $stmt_tarea->execute();
            $result_tarea = $stmt_tarea->get_result();
            $tarea_data = $result_tarea->fetch_assoc();
            
            if (!$tarea_data) {
                echo json_encode(['success' => false, 'error' => 'Tarea no encontrada']);
                return;
            }
            
            $periodo_texto = $tarea_data['periodo'];
            $periodo = $this->mapPeriodoTextoADias($periodo_texto);
            
            foreach ($empleados as $empleado) {
                // Verificar si ya existe esta tarea asignada al empleado
                $stmt = $GLOBALS['db']->prepare("SELECT id FROM tareas_activas WHERE tarea_id = ? AND empleado_id = ?");
                $stmt->bind_param('ii', $tarea_id, $empleado['id']);
                $stmt->execute();
                $result = $stmt->get_result();
                
                if ($result->num_rows > 0) {
                    $asignaciones_duplicadas++;
                    continue;
                }
                
                $fecha_fin_calc = (new DateTime($fecha_inicio))->add(new DateInterval('P'.($periodo>0?$periodo-1:0).'D'))->format('Y-m-d');
                $sql = "INSERT INTO tareas_activas (tarea_id, empleado_id, asignador_id, estado, fecha_inicio, fecha_fin, periodo, fecha_asignacion) VALUES (?, ?, ?, 'Asignado', ?, ?, ?, NOW())";
                $stmt = $GLOBALS['db']->prepare($sql);
                $stmt->bind_param('iiissi', $tarea_id, $empleado['id'], $asignador_id, $fecha_inicio, $fecha_fin_calc, $periodo);
                
                if ($stmt->execute()) {
                    $asignaciones_exitosas++;
                }
            }
            
            echo json_encode([
                'success' => true,
                'empleados' => $total_empleados,
                'asignaciones_exitosas' => $asignaciones_exitosas,
                'asignaciones_duplicadas' => $asignaciones_duplicadas,
                'message' => "Se asignó la tarea a $asignaciones_exitosas de $total_empleados empleados. Se omitieron $asignaciones_duplicadas asignaciones duplicadas."
            ]);
        }
    }
    
    // Función auxiliar para calcular fecha fin según periodo
    private function calcularFechaFin($fecha_inicio, $periodo) {
        $fecha = new DateTime($fecha_inicio);
        
        switch(strtolower($periodo)) {
            case 'diario':
                $fecha->add(new DateInterval('P1D'));
                break;
            case 'semanal':
                $fecha->add(new DateInterval('P7D'));
                break;
            case 'quincenal':
                $fecha->add(new DateInterval('P15D'));
                break;
            case 'mensual':
                $fecha->add(new DateInterval('P1M'));
                break;
            case 'bimestral':
                $fecha->add(new DateInterval('P2M'));
                break;
            case 'trimestral':
                $fecha->add(new DateInterval('P3M'));
                break;
            case 'cuatrimestral':
                $fecha->add(new DateInterval('P4M'));
                break;
            case 'semestral':
                $fecha->add(new DateInterval('P6M'));
                break;
            case 'anual':
                $fecha->add(new DateInterval('P1Y'));
                break;
            default:
                $fecha->add(new DateInterval('P1D'));
        }
        
        return $fecha->format('Y-m-d');
    }
    
    // Función auxiliar para calcular periodo en días
    private function calcularPeriodoDias($fecha_inicio, $fecha_fin) {
        $inicio = new DateTime($fecha_inicio);
        $fin = new DateTime($fecha_fin);
        $diff = $inicio->diff($fin);
        return max(1, $diff->days + 1);
    }

    private function sanitize($str) {
        return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
    }

    // Mapea periodo textual de la tabla tareas a días numéricos (coherente con cron)
    private function mapPeriodoTextoADias($p) {
        $p = strtolower(trim($p));
        return match($p) {
            'diario' => 1,
            'semanal' => 7,
            'quincenal' => 15,
            'mensual' => 30,
            'bimestral' => 60,
            'trimestral' => 90,
            'cuatrimestral' => 120,
            'semestral' => 180,
            'anual' => 365,
            default => 1,
        };
    }
}
