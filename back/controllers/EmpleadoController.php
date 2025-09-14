<?php
require_once __DIR__ . '/../config/database.php';
class EmpleadoController {
    public function infoSesion() {
        session_start();
        if (!isset($_SESSION['usuario_id'])) {
            echo json_encode(['success' => false, 'error' => 'No autenticado']);
            return;
        }
        $id = $_SESSION['usuario_id'];
        $stmt = $GLOBALS['db']->prepare('SELECT nombre, perfil FROM usuarios WHERE id = ? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result ? $result->fetch_assoc() : null;
        if ($user) {
            echo json_encode(['success' => true, 'nombre' => $user['nombre'], 'perfil' => $user['perfil']]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Usuario no encontrado']);
        }
    }

    public function tareas() {
        session_start();
        if (!isset($_SESSION['usuario_id'])) {
            echo json_encode(['success' => false, 'error' => 'No autenticado']);
            return;
        }
        $id = $_SESSION['usuario_id'];
        $sql = "SELECT t.*, ta.estado, ta.observaciones, ta.observaciones_finales, ta.fecha_inicio, ta.fecha_fin, ta.tarea_id, ta.id as tarea_activa_id FROM tareas_activas ta JOIN tareas t ON ta.tarea_id = t.id WHERE ta.empleado_id = ? ORDER BY ta.estado, ta.fecha_inicio DESC";
        $stmt = $GLOBALS['db']->prepare($sql);
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $tareas = [];
        while ($row = $result->fetch_assoc()) {
            $tareas[] = $row;
        }
        echo json_encode(['success' => true, 'tareas' => $tareas]);
    }

    public function cambiarEstadoTarea($tarea_id, $nuevo_estado) {
        session_start();
        if (!isset($_SESSION['usuario_id'])) {
            echo json_encode(['success' => false, 'error' => 'No autenticado']);
            return;
        }
        $id = $_SESSION['usuario_id'];
        $stmt = $GLOBALS['db']->prepare('UPDATE tareas_activas SET estado = ? WHERE tarea_id = ? AND empleado_id = ?');
        $stmt->bind_param('sii', $nuevo_estado, $tarea_id, $id);
        $ok = $stmt->execute();
        echo json_encode(['success' => $ok]);
    }

    public function actualizarObservaciones($tarea_id) {
        session_start();
        if (!isset($_SESSION['usuario_id'])) {
            echo json_encode(['success' => false, 'error' => 'No autenticado']);
            return;
        }
        $id = $_SESSION['usuario_id'];
        $data = json_decode(file_get_contents('php://input'), true);
        $obs = $data['observaciones'] ?? '';
        $stmt = $GLOBALS['db']->prepare('UPDATE tareas_activas SET observaciones = ? WHERE tarea_id = ? AND empleado_id = ?');
        $stmt->bind_param('sii', $obs, $tarea_id, $id);
        $ok = $stmt->execute();
        echo json_encode(['success' => $ok]);
    }

    public function detalleTarea($tarea_id) {
        session_start();
        if (!isset($_SESSION['usuario_id'])) {
            echo json_encode(['success' => false, 'error' => 'No autenticado']);
            return;
        }
        $id = $_SESSION['usuario_id'];
        $sql = "SELECT t.*, ta.estado, ta.observaciones, ta.observaciones_finales, ta.fecha_inicio, ta.fecha_fin, ta.urldoc FROM tareas_activas ta JOIN tareas t ON ta.tarea_id = t.id WHERE ta.empleado_id = ? AND ta.tarea_id = ? LIMIT 1";
        $stmt = $GLOBALS['db']->prepare($sql);
        $stmt->bind_param('ii', $id, $tarea_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $tarea = $result ? $result->fetch_assoc() : null;
        if ($tarea) {
            echo json_encode(['success' => true, 'tarea' => $tarea]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Tarea no encontrada']);
        }
    }

    /**
     * Finalizar tarea con subida de archivo de soporte
     */
    public function finalizarTareaConSoporte($tarea_id) {
        session_start();
        if (!isset($_SESSION['usuario_id'])) {
            echo json_encode(['success' => false, 'error' => 'No autenticado']);
            return;
        }

        $empleado_id = $_SESSION['usuario_id'];
        
        try {
            // Obtener observaciones finales de FormData
            $fecha_finalizacion = date('Y-m-d'); // Fecha automática (hoy)
            $observaciones_finales = $_POST['observaciones_finales'] ?? '';
            
            error_log("Observaciones finales recibidas: " . $observaciones_finales);
            
            // Verificar que la tarea pertenece al empleado y está iniciada
            $stmt = $GLOBALS['db']->prepare('SELECT id FROM tareas_activas WHERE tarea_id = ? AND empleado_id = ? AND estado = "Iniciada"');
            $stmt->bind_param('ii', $tarea_id, $empleado_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if (!$result->fetch_assoc()) {
                echo json_encode(['success' => false, 'error' => 'Tarea no encontrada o no puede ser finalizada']);
                return;
            }

            $urldoc = null;

            // Procesar archivo si se subió
            if (isset($_FILES['soporte']) && $_FILES['soporte']['error'] === UPLOAD_ERR_OK) {
                $archivo = $_FILES['soporte'];
                
                // Validar tipo de archivo
                $tiposPermitidos = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
                if (!in_array($archivo['type'], $tiposPermitidos)) {
                    echo json_encode(['success' => false, 'error' => 'Solo se permiten archivos PDF o imágenes (JPG, PNG)']);
                    return;
                }

                // Validar tamaño (máximo 5MB)
                if ($archivo['size'] > 5 * 1024 * 1024) {
                    echo json_encode(['success' => false, 'error' => 'El archivo no puede superar los 5MB']);
                    return;
                }

                // Generar nombre único para el archivo
                $extension = pathinfo($archivo['name'], PATHINFO_EXTENSION);
                $nombreArchivo = 'tarea_' . $tarea_id . '_empleado_' . $empleado_id . '_' . time() . '.' . $extension;
                $rutaDestino = __DIR__ . '/../../assets/soporteTareas/' . $nombreArchivo;

                // Crear directorio si no existe
                $directorio = dirname($rutaDestino);
                if (!is_dir($directorio)) {
                    mkdir($directorio, 0755, true);
                }

                // Mover archivo
                if (move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
                    $urldoc = 'assets/soporteTareas/' . $nombreArchivo;
                } else {
                    echo json_encode(['success' => false, 'error' => 'Error al subir el archivo']);
                    return;
                }
            }

            // Actualizar estado de la tarea a finalizada con observaciones finales
            $sql = "UPDATE tareas_activas SET estado = 'Finalizada', fecha_fin = ?, observaciones_finales = ?";
            if ($urldoc) {
                $sql .= ", urldoc = ?";
            }
            $sql .= " WHERE tarea_id = ? AND empleado_id = ?";

            $stmt = $GLOBALS['db']->prepare($sql);
            
            if ($urldoc) {
                $stmt->bind_param('sssii', $fecha_finalizacion, $observaciones_finales, $urldoc, $tarea_id, $empleado_id);
            } else {
                $stmt->bind_param('ssii', $fecha_finalizacion, $observaciones_finales, $tarea_id, $empleado_id);
            }

            if ($stmt->execute()) {
                echo json_encode([
                    'success' => true, 
                    'message' => 'Tarea finalizada exitosamente',
                    'archivo_subido' => $urldoc ? true : false,
                    'url_archivo' => $urldoc
                ]);
            } else {
                echo json_encode(['success' => false, 'error' => 'Error al finalizar la tarea']);
            }

        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error interno: ' . $e->getMessage()]);
        }
    }
}
?>
