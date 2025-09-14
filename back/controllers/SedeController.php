<?php
require_once __DIR__ . '/../config/database.php';
if (session_status() === PHP_SESSION_NONE) session_start();

class SedeController {
    public function index() {
        header('Content-Type: application/json');
        
        $onlyActive = isset($_GET['onlyActive']) ? intval($_GET['onlyActive']) : 0;
        $sql = $onlyActive ? "SELECT * FROM sedes WHERE estado=1" : "SELECT * FROM sedes";
        $result = $GLOBALS['db']->query($sql);
        $sedes = [];
        while ($row = $result->fetch_assoc()) {
            $sedes[] = $row;
        }
        echo json_encode($sedes);
    }

    public function store() {
        header('Content-Type: application/json');
        
        try {
            $data = json_decode(file_get_contents("php://input"), true);
            
            if (!$data || !isset($data['nombre']) || empty(trim($data['nombre']))) {
                echo json_encode(['success' => false, 'error' => 'El nombre de la sede es requerido']);
                return;
            }
            
            $nombre = trim($data['nombre']);
            $estado = isset($data['estado']) ? intval($data['estado']) : 1;
            $usuario = $_SESSION['usuario_id'] ?? null;
            
            if (!$usuario) {
                echo json_encode(['success' => false, 'error' => 'Usuario no autenticado']);
                return;
            }
            
            $now = date('Y-m-d H:i:s');
            
            // Verificar si ya existe una sede con el mismo nombre
            $stmt = $GLOBALS['db']->prepare("SELECT id FROM sedes WHERE nombre = ?");
            $stmt->bind_param('s', $nombre);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                echo json_encode(['success' => false, 'error' => 'Ya existe una sede con ese nombre']);
                return;
            }
            
            // Insertar nueva sede
            $stmt = $GLOBALS['db']->prepare("INSERT INTO sedes (nombre, fechaCreacion, usuario, fechaModificacion, estado) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param('ssisi', $nombre, $now, $usuario, $now, $estado);
            
            if ($stmt->execute()) {
                echo json_encode(['success' => true, 'message' => 'Sede creada exitosamente']);
            } else {
                echo json_encode(['success' => false, 'error' => 'Error al crear la sede: ' . $GLOBALS['db']->error]);
            }
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error interno: ' . $e->getMessage()]);
        }
    }

    public function update($id) {
        header('Content-Type: application/json');
        
        try {
            $data = json_decode(file_get_contents("php://input"), true);
            
            if (!$data || !isset($data['nombre']) || empty(trim($data['nombre']))) {
                echo json_encode(['success' => false, 'error' => 'El nombre de la sede es requerido']);
                return;
            }
            
            $id = intval($id);
            $nombre = trim($data['nombre']);
            $estado = isset($data['estado']) ? intval($data['estado']) : 1;
            $usuario = $_SESSION['usuario_id'] ?? null;
            
            if (!$usuario) {
                echo json_encode(['success' => false, 'error' => 'Usuario no autenticado']);
                return;
            }
            
            $now = date('Y-m-d H:i:s');
            
            // Verificar si ya existe otra sede con el mismo nombre
            $stmt = $GLOBALS['db']->prepare("SELECT id FROM sedes WHERE nombre = ? AND id != ?");
            $stmt->bind_param('si', $nombre, $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                echo json_encode(['success' => false, 'error' => 'Ya existe otra sede con ese nombre']);
                return;
            }
            
            // Actualizar sede
            $stmt = $GLOBALS['db']->prepare("UPDATE sedes SET nombre = ?, estado = ?, usuario = ?, fechaModificacion = ? WHERE id = ?");
            $stmt->bind_param('sissi', $nombre, $estado, $usuario, $now, $id);
            
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    echo json_encode(['success' => true, 'message' => 'Sede actualizada exitosamente']);
                } else {
                    echo json_encode(['success' => false, 'error' => 'No se encontró la sede a actualizar']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Error al actualizar la sede: ' . $GLOBALS['db']->error]);
            }
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error interno: ' . $e->getMessage()]);
        }
    }

    public function changeState($id) {
        header('Content-Type: application/json');
        
        try {
            $data = json_decode(file_get_contents("php://input"), true);
            
            $id = intval($id);
            $estado = isset($data['estado']) ? intval($data['estado']) : 0;
            $usuario = $_SESSION['usuario_id'] ?? null;
            
            if (!$usuario) {
                echo json_encode(['success' => false, 'error' => 'Usuario no autenticado']);
                return;
            }
            
            $now = date('Y-m-d H:i:s');
            
            $stmt = $GLOBALS['db']->prepare("UPDATE sedes SET estado = ?, usuario = ?, fechaModificacion = ? WHERE id = ?");
            $stmt->bind_param('isis', $estado, $usuario, $now, $id);
            
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    echo json_encode(['success' => true, 'message' => 'Estado actualizado exitosamente']);
                } else {
                    echo json_encode(['success' => false, 'error' => 'No se encontró la sede']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Error al cambiar estado: ' . $GLOBALS['db']->error]);
            }
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error interno: ' . $e->getMessage()]);
        }
    }

    public function destroy($id) {
        header('Content-Type: application/json');
        
        try {
            $id = intval($id);
            $usuario = $_SESSION['usuario_id'] ?? null;
            
            if (!$usuario) {
                echo json_encode(['success' => false, 'error' => 'Usuario no autenticado']);
                return;
            }
            
            $now = date('Y-m-d H:i:s');
            
            // Cambiar estado a inactivo en lugar de eliminar físicamente
            $stmt = $GLOBALS['db']->prepare("UPDATE sedes SET estado = 0, usuario = ?, fechaModificacion = ? WHERE id = ?");
            $stmt->bind_param('isi', $usuario, $now, $id);
            
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    echo json_encode(['success' => true, 'message' => 'Sede eliminada exitosamente']);
                } else {
                    echo json_encode(['success' => false, 'error' => 'No se encontró la sede']);
                }
            } else {
                echo json_encode(['success' => false, 'error' => 'Error al eliminar sede: ' . $GLOBALS['db']->error]);
            }
            
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error interno: ' . $e->getMessage()]);
        }
    }
}
