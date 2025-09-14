/**
 * Dashboard JavaScript - Sistema de Gestión de Tareas
 * Maneja la funcionalidad del dashboard principal incluyendo sesiones
 */

class DashboardManager {
    constructor() {
        this.checkInterval = 60000; // Verificar sesión cada 60 segundos
        this.renewalInterval = 600000; // Renovar sesión cada 10 minutos
        this.warningTime = 300; // Mostrar alerta 5 minutos antes de expirar
        this.intervalId = null;
        this.renewalIntervalId = null;
        this.warningShown = false;
        
        this.init();
    }
    
    init() {
        console.log('Inicializando Dashboard Manager...');
        
        // Verificar sesión inicial
        this.verificarSesion();
        
        // Configurar verificación periódica de sesión
        this.iniciarVerificacionPeriodica();
        
        // Configurar renovación automática de sesión
        this.iniciarRenovacionAutomatica();
        
        // Configurar funcionalidad de logout
        this.configurarLogout();
        
        // Configurar detección de actividad del usuario
        this.configurarDeteccionActividad();
        
        // Cargar nombre del usuario
        this.cargarInfoUsuario();
    }
    
    /**
     * Verificar estado de la sesión actual
     */
    async verificarSesion() {
        try {
            const response = await fetch('../back/routes/web.php?action=verificar_sesion', {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json'
                }
            });
            
            if (!response.ok) {
                throw new Error('Error en la respuesta del servidor');
            }
            
            const data = await response.json();
            
            if (data.success && data.autenticado) {
                // Sesión válida
                this.actualizarInfoUsuario(data.usuario);
                
                // Verificar si está cerca de expirar
                if (data.cercaDeExpirar && !this.warningShown) {
                    this.mostrarAdvertenciaExpiracion(data.tiempoRestante);
                }
                
                return true;
            } else {
                // Sesión inválida o expirada
                console.log('Sesión no válida, redirigiendo al login...');
                this.redirigirLogin();
                return false;
            }
            
        } catch (error) {
            console.error('Error al verificar sesión:', error);
            // En caso de error de red, no redirigir inmediatamente
            return false;
        }
    }
    
    /**
     * Renovar sesión actual
     */
    async renovarSesion() {
        try {
            const response = await fetch('../back/routes/web.php?action=renovar_sesion', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json'
                }
            });
            
            if (!response.ok) {
                throw new Error('Error en la respuesta del servidor');
            }
            
            const data = await response.json();
            
            if (data.success) {
                console.log('Sesión renovada automáticamente');
                this.warningShown = false; // Reset warning
                return true;
            } else {
                console.error('Error al renovar sesión:', data.error);
                this.redirigirLogin();
                return false;
            }
            
        } catch (error) {
            console.error('Error al renovar sesión:', error);
            return false;
        }
    }
    
    /**
     * Cerrar sesión
     */
    async cerrarSesion() {
        try {
            // Mostrar indicador de carga
            const logoutBtn = document.getElementById('logoutBtn');
            if (logoutBtn) {
                logoutBtn.style.opacity = '0.6';
                logoutBtn.style.pointerEvents = 'none';
            }
            
            const response = await fetch('../back/routes/web.php?action=logout', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json'
                }
            });
            
            // Independientemente de la respuesta, redirigir al login
            this.redirigirLogin();
            
        } catch (error) {
            console.error('Error al cerrar sesión:', error);
            // Redirigir de todas formas por seguridad
            this.redirigirLogin();
        }
    }
    
    /**
     * Iniciar verificación periódica de sesión
     */
    iniciarVerificacionPeriodica() {
        this.intervalId = setInterval(() => {
            this.verificarSesion();
        }, this.checkInterval);
    }
    
    /**
     * Iniciar renovación automática de sesión
     */
    iniciarRenovacionAutomatica() {
        this.renewalIntervalId = setInterval(() => {
            this.renovarSesion();
        }, this.renewalInterval);
    }
    
    /**
     * Configurar funcionalidad de logout
     */
    configurarLogout() {
        const logoutBtn = document.getElementById('logoutBtn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', (e) => {
                e.preventDefault();
                
                if (confirm('¿Está seguro que desea cerrar sesión?')) {
                    this.cerrarSesion();
                }
            });
        }
    }
    
    /**
     * Configurar detección de actividad del usuario
     */
    configurarDeteccionActividad() {
        let activityTimer;
        
        const resetActivityTimer = () => {
            clearTimeout(activityTimer);
            activityTimer = setTimeout(() => {
                // Usuario inactivo por 5 minutos - renovar sesión
                console.log('Usuario inactivo, renovando sesión...');
                this.renovarSesion();
            }, 300000); // 5 minutos
        };
        
        // Eventos que indican actividad del usuario
        const eventos = ['mousedown', 'mousemove', 'keypress', 'scroll', 'touchstart', 'click'];
        eventos.forEach(evento => {
            document.addEventListener(evento, resetActivityTimer, true);
        });
        
        resetActivityTimer();
    }
    
    /**
     * Mostrar advertencia de expiración de sesión
     */
    mostrarAdvertenciaExpiracion(tiempoRestante) {
        this.warningShown = true;
        
        const minutos = Math.floor(tiempoRestante / 60);
        const segundos = tiempoRestante % 60;
        
        const mensaje = `Su sesión expirará en ${minutos} minutos y ${segundos} segundos. ¿Desea continuar?`;
        
        if (confirm(mensaje)) {
            this.renovarSesion();
        } else {
            this.cerrarSesion();
        }
    }
    
    /**
     * Cargar información del usuario desde la sesión
     */
    async cargarInfoUsuario() {
        try {
            const response = await fetch('../back/routes/web.php?action=verificar_sesion', {
                method: 'GET',
                credentials: 'same-origin'
            });
            
            const data = await response.json();
            
            if (data.success && data.autenticado && data.usuario) {
                this.actualizarInfoUsuario(data.usuario);
            }
            
        } catch (error) {
            console.error('Error al cargar información del usuario:', error);
        }
    }
    
    /**
     * Actualizar información del usuario en la interfaz
     */
    actualizarInfoUsuario(usuario) {
        const nombreUsuarioElement = document.getElementById('nombreUsuario');
        if (nombreUsuarioElement && usuario.nombre) {
            nombreUsuarioElement.textContent = usuario.nombre;
        }
        
        // Mostrar sede si existe y no es admin
        if (usuario.sede && usuario.perfil !== 'admin') {
            // Buscar o crear elemento para mostrar la sede
            let sedeElement = document.getElementById('sedeUsuario');
            if (!sedeElement) {
                sedeElement = document.createElement('small');
                sedeElement.id = 'sedeUsuario';
                sedeElement.className = 'text-muted d-block';
                
                // Insertar después del nombre del usuario
                if (nombreUsuarioElement && nombreUsuarioElement.parentNode) {
                    nombreUsuarioElement.parentNode.appendChild(sedeElement);
                }
            }
            
            if (sedeElement) {
                // Para supervisores con múltiples sedes, formatear el texto
                if (usuario.perfil === 'supervisor' && usuario.sede.includes(',')) {
                    const sedes = usuario.sede.split(',');
                    const cantidadSedes = sedes.length;
                    sedeElement.textContent = `Sedes asignadas: ${cantidadSedes} sedes`;
                    sedeElement.title = `Sedes: ${usuario.sede}`;
                } else {
                    sedeElement.textContent = `Sede: ${usuario.sede}`;
                }
            }
        }
        
        // Mostrar información del perfil
        const perfilElement = document.getElementById('perfilUsuario');
        if (perfilElement && usuario.perfil) {
            const perfiles = {
                'admin': 'Administrador',
                'empleado': 'Empleado', 
                'supervisor': 'Supervisor',
                'consejo': 'Consejo'
            };
            perfilElement.textContent = perfiles[usuario.perfil] || usuario.perfil;
        }
        
        // Filtrar opciones del dashboard según el perfil
        this.filtrarOpcionesDashboard(usuario.perfil);
    }
    
    /**
     * Filtrar opciones del dashboard según el perfil del usuario
     */
    filtrarOpcionesDashboard(perfil) {
        const todasLasOpciones = document.querySelectorAll('#dashboard-options .col-6');
        const perfilNorm = (perfil || '').toString().trim().toLowerCase();
        console.log('[Dashboard] Perfil detectado:', perfil, 'normalizado:', perfilNorm);
        // Ocultar todo inicialmente
        todasLasOpciones.forEach(op => op.style.display = 'none');
        let selectores = [];
        switch (perfilNorm) {
            case 'admin':
                selectores = ['.option-admin'];
                break;
            case 'supervisor':
                selectores = ['.option-supervisor'];
                break;
            case 'consejo':
                selectores = ['.option-consejo'];
                break;
            default:
                // Si no coincide, intentar detección por presencia de clases específicas mínimas
                if (document.querySelector('.option-consejo')) {
                    selectores = ['.option-consejo'];
                }
                break;
        }
        if (selectores.length === 0) {
            console.warn('[Dashboard] Perfil sin coincidencia, no se mostrarán opciones.');
        }
        selectores.forEach(sel => {
            document.querySelectorAll(sel).forEach(el => el.style.display = 'block');
        });
    }
    
    /**
     * Redirigir al login
     */
    redirigirLogin() {
        // Limpiar intervalos
        this.destruir();
        
        // Redirigir
        window.location.href = '../index.php';
    }
    
    /**
     * Destruir el gestor de dashboard
     */
    destruir() {
        if (this.intervalId) {
            clearInterval(this.intervalId);
            this.intervalId = null;
        }
        if (this.renewalIntervalId) {
            clearInterval(this.renewalIntervalId);
            this.renewalIntervalId = null;
        }
    }
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM cargado, inicializando Dashboard...');
    
    // Crear instancia global del gestor de dashboard
    window.dashboardManager = new DashboardManager();
});

// Limpiar al salir de la página
window.addEventListener('beforeunload', function() {
    if (window.dashboardManager) {
        window.dashboardManager.destruir();
    }
});

// Manejar errores globales
window.addEventListener('error', function(e) {
    console.error('Error global en dashboard:', e.error);
});
