/**
 * Login JavaScript - Sistema de Gestión de Tareas
 * Maneja el login con funcionalidades de sesión mejoradas
 */

class LoginManager {
    constructor() {
        this.init();
    }
    
    init() {
        console.log('Inicializando Login Manager...');
        
        // Configurar formulario de login
        this.configurarFormulario();
        
        // Verificar si ya hay sesión activa
        this.verificarSesionExistente();
    }
    
    /**
     * Configurar el formulario de login
     */
    configurarFormulario() {
        const form = document.getElementById('loginForm') || document.querySelector('form');
        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.procesarLogin();
            });
        }
        
        // Configurar botón de mostrar/ocultar contraseña si existe
        const togglePassword = document.getElementById('togglePassword');
        if (togglePassword) {
            togglePassword.addEventListener('click', this.togglePasswordVisibility);
        }
    }
    
    /**
     * Procesar el login del usuario
     */
    async procesarLogin() {
        try {
            // Obtener datos del formulario
            const username = document.querySelector('input[name="username"]').value;
            const password = document.querySelector('input[name="password"]').value;
            
            if (!username || !password) {
                this.mostrarMensaje('Por favor complete todos los campos', 'error');
                return;
            }
            
            // Mostrar loading
            this.mostrarCargando(true);
            
            // Enviar petición de login
            const response = await fetch('back/routes/web.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=login&username=${encodeURIComponent(username)}&password=${encodeURIComponent(password)}`,
                credentials: 'same-origin'
            });
            
            // Procesar respuesta
            const text = await response.text();
            console.log('Respuesta del servidor:', text);
            
            let data = {};
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('Error al parsear JSON:', e);
                this.mostrarMensaje('Error inesperado en el servidor.', 'error');
                return;
            }
            
            if (data.success) {
                this.mostrarMensaje('Login exitoso, redirigiendo...', 'success');
                
                // Redirigir según el perfil
                setTimeout(() => {
                    if (data.perfil === 'admin') {
                        window.location.href = 'vistas/dashboard.php';
                    } else if (data.perfil === 'empleado') {
                        window.location.href = 'vistas/empleados.php';
                    } else if (data.perfil === 'supervisor') {
                        window.location.href = 'vistas/dashboard.php';
                    } else if (data.perfil === 'consejo') {
                        window.location.href = 'vistas/dashboard.php';
                    } else {
                        console.error('Perfil no reconocido:', data.perfil);
                        this.mostrarMensaje('Perfil no reconocido', 'error');
                    }
                }, 1000);
                
            } else {
                this.mostrarMensaje(data.error || 'Usuario o contraseña incorrectos', 'error');
            }
            
        } catch (error) {
            console.error('Error en login:', error);
            this.mostrarMensaje('Error de conexión. Inténtelo nuevamente.', 'error');
        } finally {
            this.mostrarCargando(false);
        }
    }
    
    /**
     * Verificar si ya hay una sesión activa
     */
    async verificarSesionExistente() {
        try {
            const response = await fetch('back/routes/web.php?action=verificar_sesion', {
                method: 'GET',
                credentials: 'same-origin'
            });
            
            if (response.ok) {
                const data = await response.json();
                
                if (data.success && data.autenticado) {
                    // Ya hay sesión activa, redirigir
                    console.log('Sesión activa encontrada, redirigiendo...');
                    
                    if (data.usuario.perfil === 'admin') {
                        window.location.href = 'vistas/dashboard.php';
                    } else if (data.usuario.perfil === 'empleado') {
                        window.location.href = 'vistas/empleados.php';
                    } else if (data.usuario.perfil === 'supervisor') {
                        window.location.href = 'vistas/dashboard.php';
                    } else if (data.usuario.perfil === 'consejo') {
                        window.location.href = 'vistas/dashboard.php';
                    }
                }
            }
            
        } catch (error) {
            console.log('No hay sesión activa');
        }
    }
    
    /**
     * Mostrar/ocultar contraseña
     */
    togglePasswordVisibility() {
        const passwordInput = document.querySelector('input[name="password"]');
        const toggleIcon = document.querySelector('#togglePassword i');
        
        if (passwordInput && toggleIcon) {
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.className = 'fas fa-eye-slash';
            } else {
                passwordInput.type = 'password';
                toggleIcon.className = 'fas fa-eye';
            }
        }
    }
    
    /**
     * Mostrar mensaje al usuario
     */
    mostrarMensaje(mensaje, tipo) {
        const mensajeDiv = document.getElementById('mensaje');
        if (mensajeDiv) {
            mensajeDiv.style.display = 'block';
            mensajeDiv.className = `alert ${tipo === 'error' ? 'alert-danger' : 'alert-success'}`;
            mensajeDiv.textContent = mensaje;
            
            // Auto-ocultar después de 5 segundos
            setTimeout(() => {
                mensajeDiv.style.display = 'none';
            }, 5000);
        } else {
            // Fallback a alert si no hay div de mensaje
            alert(mensaje);
        }
    }
    
    /**
     * Mostrar/ocultar indicador de carga
     */
    mostrarCargando(mostrar) {
        const submitBtn = document.querySelector('button[type="submit"]');
        
        if (submitBtn) {
            if (mostrar) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Iniciando sesión...';
            } else {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Iniciar Sesion';
            }
        }
    }
}

// Función legacy para compatibilidad
function loginUsuario() {
    if (window.loginManager) {
        window.loginManager.procesarLogin();
    }
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM cargado, inicializando Login...');
    
    // Crear instancia global del gestor de login
    window.loginManager = new LoginManager();
});

// Manejar errores globales
window.addEventListener('error', function(e) {
    console.error('Error global en login:', e.error);
});
