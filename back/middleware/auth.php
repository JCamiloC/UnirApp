<?php
// Middleware de autenticación básico
function checkAuth() {
    session_start();
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'No autorizado']);
        exit;
    }
}

// Configuración de duración de sesión (30 minutos por defecto)
define('SESSION_TIMEOUT', 1800); // 30 minutos en segundos

/**
 * Verificar si la sesión es válida y no ha expirado
 */
function verificarSesionValida() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Verificar si existe sesión de usuario
    if (!isset($_SESSION['usuario_id'])) {
        return false;
    }
    
    // Verificar tiempo de expiración
    if (isset($_SESSION['ultimo_acceso'])) {
        $tiempoInactivo = time() - $_SESSION['ultimo_acceso'];
        
        if ($tiempoInactivo > SESSION_TIMEOUT) {
            // Sesión expirada - destruir
            destruirSesion();
            return false;
        }
    }
    
    // Actualizar último acceso
    $_SESSION['ultimo_acceso'] = time();
    return true;
}

/**
 * Destruir sesión completamente
 */
function destruirSesion() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Eliminar todas las variables de sesión
    $_SESSION = array();
    
    // Eliminar cookie de sesión si existe
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destruir la sesión
    session_destroy();
}

/**
 * Verificar autenticación para páginas web (redirige a login)
 */
function requireAuth() {
    if (!verificarSesionValida()) {
        header("Location: ../index.php");
        exit();
    }
}

/**
 * Obtener tiempo restante de sesión en segundos
 */
function tiempoRestanteSesion() {
    if (!isset($_SESSION['ultimo_acceso'])) {
        return 0;
    }
    
    $tiempoTranscurrido = time() - $_SESSION['ultimo_acceso'];
    $tiempoRestante = SESSION_TIMEOUT - $tiempoTranscurrido;
    
    return max(0, $tiempoRestante);
}

/**
 * Renovar sesión (actualizar tiempo de último acceso)
 */
function renovarSesion() {
    if (verificarSesionValida()) {
        $_SESSION['ultimo_acceso'] = time();
        return true;
    }
    return false;
}
