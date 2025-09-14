<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';

class LoginController {
    public function login() {
        file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . " [LOGIN] INICIO " . json_encode([
            'POST' => $_POST,
            'RAW' => file_get_contents('php://input')
        ]) . "\n", FILE_APPEND);
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'error' => 'Método no permitido']);
                exit;
            }
            // Permitir login por JSON (application/json)
            $username = '';
            $password = '';
            if (isset($_POST['username']) && isset($_POST['password'])) {
                $username = $_POST['username'];
                $password = $_POST['password'];
            } else {
                $input = file_get_contents('php://input');
                $data = json_decode($input, true);
                file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . " [LOGIN] JSON DATA: " . json_encode($data) . "\n", FILE_APPEND);
                if (is_array($data)) {
                    $username = $data['username'] ?? '';
                    $password = $data['password'] ?? '';
                }
            }
            file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . " [LOGIN] USERNAME: $username, PASSWORD: " . strlen($password) . " chars\n", FILE_APPEND);
            if (empty($username) || empty($password)) {
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'Usuario y contraseña requeridos']);
                exit;
            }
            $db = $GLOBALS['db'];
            $stmt = $db->prepare('SELECT * FROM usuarios WHERE correo = ? LIMIT 1');
            if (!$stmt) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Error en la base de datos']);
                exit;
            }
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result ? $result->fetch_assoc() : null;
            
            // Obtener nombres de las sedes para mostrar
            $sede_nombres = '';
            if ($user && $user['sede']) {
                if ($user['perfil'] === 'supervisor' && strpos($user['sede'], ',') !== false) {
                    // Para supervisores con múltiples sedes
                    $sede_ids = explode(',', $user['sede']);
                    $sede_ids_escaped = array_map('intval', $sede_ids);
                    $sede_ids_str = implode(',', $sede_ids_escaped);
                    
                    $sede_query = "SELECT nombre FROM sedes WHERE id IN ($sede_ids_str) AND estado = 1";
                    $sede_result = $db->query($sede_query);
                    $nombres_sedes = [];
                    while ($sede_row = $sede_result->fetch_assoc()) {
                        $nombres_sedes[] = $sede_row['nombre'];
                    }
                    $sede_nombres = implode(', ', $nombres_sedes);
                } else {
                    // Para otros perfiles con una sola sede
                    $sede_id = intval($user['sede']);
                    $sede_query = "SELECT nombre FROM sedes WHERE id = $sede_id AND estado = 1";
                    $sede_result = $db->query($sede_query);
                    if ($sede_result && $sede_row = $sede_result->fetch_assoc()) {
                        $sede_nombres = $sede_row['nombre'];
                    }
                }
            }
            
            file_put_contents(__DIR__ . '/../debug.log', date('Y-m-d H:i:s') . " [LOGIN] USER: " . json_encode($user) . "\n", FILE_APPEND);
            if ($user && password_verify($password, $user['password'])) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['usuario_id'] = $user['id'];
                $_SESSION['usuario_nombre'] = $user['nombre'] ?? '';
                $_SESSION['usuario_email'] = $user['correo'];
                $_SESSION['usuario_perfil'] = $user['perfil'];
                $_SESSION['usuario_sede'] = $sede_nombres;
                $_SESSION['usuario_sede_ids'] = $user['sede']; // Guardar también los IDs para filtros
                $_SESSION['ultimo_acceso'] = time();
                $_SESSION['inicio_sesion'] = time();
                
                // Regenerar ID de sesión por seguridad
                session_regenerate_id(true);
                
                // Devolver el perfil del usuario
                echo json_encode([
                    'success' => true,
                    'perfil' => $user['perfil'],
                    'usuario' => [
                        'id' => $user['id'],
                        'nombre' => $user['nombre'] ?? '',
                        'email' => $user['correo'],
                        'sede' => $sede_nombres
                    ]
                ]);
            } else {
                http_response_code(401);
                echo json_encode(['success' => false, 'error' => 'Credenciales incorrectas']);
            }
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        }
        exit;
    }
    
    /**
     * Cerrar sesión
     */
    public function logout() {
        try {
            destruirSesion();
            echo json_encode(['success' => true, 'message' => 'Sesión cerrada exitosamente']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error al cerrar sesión']);
        }
        exit;
    }
    
    /**
     * Verificar estado de sesión actual
     */
    public function verificarSesion() {
        try {
            if (verificarSesionValida()) {
                echo json_encode([
                    'success' => true,
                    'autenticado' => true,
                    'usuario' => [
                        'id' => $_SESSION['usuario_id'],
                        'nombre' => $_SESSION['usuario_nombre'] ?? '',
                        'email' => $_SESSION['usuario_email'] ?? '',
                        'perfil' => $_SESSION['usuario_perfil'] ?? '',
                        'sede' => $_SESSION['usuario_sede'] ?? ''
                    ],
                    'tiempoRestante' => tiempoRestanteSesion(),
                    'cercaDeExpirar' => (tiempoRestanteSesion() <= 300) // 5 minutos
                ]);
            } else {
                echo json_encode([
                    'success' => true,
                    'autenticado' => false,
                    'message' => 'Sesión no válida o expirada'
                ]);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error al verificar sesión']);
        }
        exit;
    }
    
    /**
     * Renovar sesión actual
     */
    public function renovar() {
        try {
            if (renovarSesion()) {
                echo json_encode([
                    'success' => true,
                    'message' => 'Sesión renovada exitosamente',
                    'tiempoRestante' => tiempoRestanteSesion()
                ]);
            } else {
                echo json_encode(['success' => false, 'error' => 'No se pudo renovar la sesión']);
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => 'Error al renovar sesión']);
        }
        exit;
    }
}
