<?php
require_once __DIR__ . '/../config/database.php';

class UsuarioController {
    // Listar todos los usuarios o solo activos si se pasa ?onlyActive=1
    public function index() {
        // Si la petición es para sedes activas (select dinámico)
        if (isset($_GET['sedes'])) {
            $this->sedesActivas();
            return;
        }
        $onlyActive = isset($_GET['onlyActive']) ? intval($_GET['onlyActive']) : 0;
        $sql = $onlyActive ? "SELECT * FROM usuarios WHERE estado=1" : "SELECT * FROM usuarios";
        $result = $GLOBALS['db']->query($sql);
        $usuarios = [];
        while ($row = $result->fetch_assoc()) {
            $usuarios[] = $row;
        }
        echo json_encode($usuarios);
    }

    public function store() {
        try {
            $data = json_decode(file_get_contents("php://input"), true);
            
            // Validar campos obligatorios
            if (empty($data['nombre']) || empty($data['correo']) || empty($data['password'])) {
                echo json_encode(['success' => false, 'error' => 'Nombre, correo y contraseña son obligatorios para nuevos usuarios']);
                return;
            }
            
            // Validar que el email no esté duplicado
            $correo = $this->sanitize($data['correo']);
            if ($this->emailExiste($correo)) {
                echo json_encode(['success' => false, 'error' => 'Ya existe un usuario registrado con este correo electrónico']);
                return;
            }
            
            $nombre = $this->sanitize($data['nombre']);
            $password = password_hash($data['password'], PASSWORD_DEFAULT);
            $celular = $this->sanitize($data['celular']);
            $identificacion = $this->sanitize($data['identificacion']);
            // Para supervisores, sede puede ser comma-separated, para otros es un solo ID
            $sede = $this->sanitize($data['sede']);
            $perfil = $this->sanitize($data['perfil']);
            
            $sql = "INSERT INTO usuarios (nombre, password, celular, correo, identificacion, sede, perfil, estado) VALUES ('$nombre', '$password', '$celular', '$correo', '$identificacion', '$sede', '$perfil', 1)";
            $GLOBALS['db']->query($sql);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function update($id) {
        try {
            $data = json_decode(file_get_contents("php://input"), true);
            
            // Validar campos obligatorios
            if (empty($data['nombre']) || empty($data['correo'])) {
                echo json_encode(['success' => false, 'error' => 'Nombre y correo son obligatorios']);
                return;
            }
            
            // Validar que el email no esté duplicado (excluyendo el usuario actual)
            $correo = $this->sanitize($data['correo']);
            if ($this->emailExiste($correo, $id)) {
                echo json_encode(['success' => false, 'error' => 'Ya existe otro usuario registrado con este correo electrónico']);
                return;
            }
            
            $nombre = $this->sanitize($data['nombre']);
            $celular = $this->sanitize($data['celular']);
            $identificacion = $this->sanitize($data['identificacion']);
            // Para supervisores, sede puede ser comma-separated, para otros es un solo ID
            $sede = $this->sanitize($data['sede']);
            $perfil = $this->sanitize($data['perfil']);
            
            // Construir la consulta SQL base
            $sql = "UPDATE usuarios SET nombre='$nombre', celular='$celular', correo='$correo', identificacion='$identificacion', sede='$sede', perfil='$perfil'";
            
            // Solo actualizar el password si se proporciona uno nuevo
            if (isset($data['cambiarPassword']) && $data['cambiarPassword'] && !empty($data['password'])) {
                $password = password_hash($data['password'], PASSWORD_DEFAULT);
                $sql .= ", password='$password'";
            }
            
            $sql .= " WHERE id=$id";
            
            $GLOBALS['db']->query($sql);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    public function delete($id) {
        try {
            $sql = "UPDATE usuarios SET estado=0 WHERE id=$id";
            $GLOBALS['db']->query($sql);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
    }

    // Para llenar el select de sedes activas en el frontend
    public function sedesActivas() {
        $sql = "SELECT id, nombre FROM sedes WHERE estado=1";
        $result = $GLOBALS['db']->query($sql);
        $sedes = [];
        while ($row = $result->fetch_assoc()) {
            $sedes[] = $row;
        }
        echo json_encode($sedes);
    }

    // Sanitización básica para evitar inyección
    private function sanitize($str) {
        return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
    }
    
    // Función para verificar si un email ya existe
    private function emailExiste($email, $excluirId = null) {
        $email = $this->sanitize($email);
        $sql = "SELECT id FROM usuarios WHERE correo = '$email' AND estado = 1";
        
        // Si se proporciona un ID, excluirlo de la búsqueda (para ediciones)
        if ($excluirId) {
            $sql .= " AND id != " . intval($excluirId);
        }
        
        $result = $GLOBALS['db']->query($sql);
        return $result->num_rows > 0;
    }
}
