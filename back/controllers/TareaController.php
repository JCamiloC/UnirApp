<?php
require_once __DIR__ . '/../config/database.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
class TareaController {
    public function index() {
        // Limpiar cualquier salida previa
        ob_clean();
        header('Content-Type: application/json; charset=utf-8');
        
        // Debug log
        file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . " TareaController::index() llamado\n", FILE_APPEND);
        
        try {
            $sql = "SELECT * FROM tareas";
            $result = $GLOBALS['db']->query($sql);
            
            if (!$result) {
                throw new Exception("Error en consulta SQL: " . $GLOBALS['db']->error);
            }
            
            $tareas = [];
            while ($row = $result->fetch_assoc()) {
                // Verificar y limpiar la codificación UTF-8 de cada campo
                $cleanRow = [];
                foreach ($row as $key => $value) {
                    if (is_string($value)) {
                        // Limpiar y validar UTF-8
                        $cleanValue = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
                        $cleanRow[$key] = $cleanValue;
                    } else {
                        $cleanRow[$key] = $value;
                    }
                }
                $tareas[] = $cleanRow;
            }
            
            file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . " Tareas encontradas: " . count($tareas) . "\n", FILE_APPEND);
            
            $json = json_encode($tareas, JSON_UNESCAPED_UNICODE);
            if ($json === false) {
                throw new Exception("Error al codificar JSON: " . json_last_error_msg());
            }
            
            file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . " JSON generado correctamente, longitud: " . strlen($json) . "\n", FILE_APPEND);
            
            echo $json;
            file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . " Respuesta enviada\n", FILE_APPEND);
            
        } catch (Exception $e) {
            file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . " Error: " . $e->getMessage() . "\n", FILE_APPEND);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        
        // Enviar el buffer y terminar
        ob_end_flush();
        exit;
    }

    public function store() {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $data = json_decode(file_get_contents("php://input"), true);
            $gestion = isset($data['gestion']) ? $this->sanitize($data['gestion']) : '';
            $dependencia = isset($data['dependencia']) ? $this->sanitize($data['dependencia']) : '';
            $az = isset($data['az']) ? $this->sanitize($data['az']) : '';
            $contenido = isset($data['contenido']) ? $this->sanitize($data['contenido']) : '';
            $tipo = isset($data['tipo']) ? $this->sanitize($data['tipo']) : '';
            $descripcion = isset($data['descripcion']) ? $this->sanitize($data['descripcion']) : '';
            $periodo = isset($data['periodo']) ? $this->sanitize($data['periodo']) : '';
            $estado = isset($data['estado']) ? intval($data['estado']) : 1;
            $usuario = isset($_SESSION['usuario_id']) ? intval($_SESSION['usuario_id']) : 1;
            $now = date('Y-m-d H:i:s');
            $sql = "INSERT INTO tareas (gestion, dependencia, az, contenido, tipo, descripcion, periodo, estado, usuario_creacion, fecha_creacion, usuario_modificacion, fecha_modificacion) VALUES ('$gestion', '$dependencia', '$az', '$contenido', '$tipo', '$descripcion', '$periodo', $estado, $usuario, '$now', $usuario, '$now')";
            $GLOBALS['db']->query($sql);
            echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    public function update($id) {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $data = json_decode(file_get_contents("php://input"), true);
            $gestion = isset($data['gestion']) ? $this->sanitize($data['gestion']) : '';
            $dependencia = isset($data['dependencia']) ? $this->sanitize($data['dependencia']) : '';
            $az = isset($data['az']) ? $this->sanitize($data['az']) : '';
            $contenido = isset($data['contenido']) ? $this->sanitize($data['contenido']) : '';
            $tipo = isset($data['tipo']) ? $this->sanitize($data['tipo']) : '';
            $descripcion = isset($data['descripcion']) ? $this->sanitize($data['descripcion']) : '';
            $periodo = isset($data['periodo']) ? $this->sanitize($data['periodo']) : '';
            $estado = isset($data['estado']) ? intval($data['estado']) : 1;
            $usuario = isset($_SESSION['usuario_id']) ? intval($_SESSION['usuario_id']) : 1;
            $now = date('Y-m-d H:i:s');
            $sql = "UPDATE tareas SET gestion='$gestion', dependencia='$dependencia', az='$az', contenido='$contenido', tipo='$tipo', descripcion='$descripcion', periodo='$periodo', estado=$estado, usuario_modificacion=$usuario, fecha_modificacion='$now' WHERE id=$id";
            $GLOBALS['db']->query($sql);
            echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    public function delete($id) {
        header('Content-Type: application/json; charset=utf-8');
        try {
            $usuario = isset($_SESSION['usuario_id']) ? intval($_SESSION['usuario_id']) : 1;
            $now = date('Y-m-d H:i:s');
            $sql = "UPDATE tareas SET estado=0, usuario_modificacion=$usuario, fecha_modificacion='$now' WHERE id=$id";
            $GLOBALS['db']->query($sql);
            echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    private function sanitize($str) {
        // Limpiar y validar UTF-8
        $str = mb_convert_encoding($str, 'UTF-8', 'UTF-8');
        return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
    }
}
