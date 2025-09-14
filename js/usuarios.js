let modalUsuario;
document.addEventListener('DOMContentLoaded', function() {
    listarUsuarios();
    cargarSedes();

    // Inicializar modal Bootstrap
    const modalEl = document.getElementById('modalUsuario');
    if (window.bootstrap && bootstrap.Modal) {
        modalUsuario = new bootstrap.Modal(modalEl);
    } else if (window.jQuery && window.jQuery.fn.modal) {
        modalUsuario = $(modalEl);
    }

    document.getElementById('btnNuevoUsuario').onclick = function() {
        abrirModalUsuario();
    };
    document.getElementById('btnCancelarUsuario').onclick = function() {
        cerrarModalUsuario();
    };
    document.getElementById('formUsuario').onsubmit = function(e) {
        e.preventDefault();
        guardarUsuario();
    };

    // Event listener para cambio de perfil
    document.getElementById('perfil').addEventListener('change', function() {
        manejarCambioPerfil();
    });
});

function listarUsuarios() {
    fetch('../back/usuarios', { method: 'GET' })
        .then(r => r.json())
        .then(data => {
            let tbody = document.querySelector('#tablaUsuarios tbody');
            tbody.innerHTML = '';
            data.forEach(u => {
                // Formatear las sedes para mostrar
                let sedesTexto = u.sede;
                if (u.perfil === 'supervisor' && u.sede && u.sede.includes(',')) {
                    // Para supervisores con múltiples sedes, mostrar cantidad
                    const cantidadSedes = u.sede.split(',').length;
                    sedesTexto = `${cantidadSedes} sedes asignadas`;
                }

                let tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${u.nombre}</td>
                    <td>${u.celular}</td>
                    <td>${u.correo}</td>
                    <td>${u.identificacion}</td>
                    <td title="${u.sede}">${sedesTexto}</td>
                    <td><span class="badge bg-info text-dark">${u.perfil}</span></td>
                    <td><span class="badge ${u.estado == 1 ? 'bg-success' : 'bg-secondary'}">${u.estado == 1 ? 'Activo' : 'Inactivo'}</span></td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-primary me-1 btn-editar-usuario" data-id="${u.id}"><i class="bi bi-pencil"></i> Editar</button>
                        <button type="button" class="btn btn-sm btn-danger btn-eliminar-usuario" data-id="${u.id}"><i class="bi bi-trash"></i> Eliminar</button>
                    </td>
                `;
                tbody.appendChild(tr);
            });

            // Asignar eventos a los nuevos botones
            document.querySelectorAll('.btn-editar-usuario').forEach(btn => {
                btn.onclick = function() {
                    editarUsuario(this.getAttribute('data-id'));
                };
            });
            document.querySelectorAll('.btn-eliminar-usuario').forEach(btn => {
                btn.onclick = function() {
                    eliminarUsuario(this.getAttribute('data-id'));
                };
            });
        });
}

function cargarSedes() {
    fetch('../back/usuarios?sedes=1')
        .then(r => r.json())
        .then(data => {
            let select = document.getElementById('sede');
            select.innerHTML = '';
            data.forEach(s => {
                let opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.nombre;
                select.appendChild(opt);
            });

            // Cargar sedes para checkboxes múltiples
            cargarSedesMultiples(data);
        });
}

function cargarSedesMultiples(sedes) {
    const container = document.getElementById('checkboxesSedes');
    if (!container) return;
    
    container.innerHTML = '';
    sedes.forEach(sede => {
        const div = document.createElement('div');
        div.className = 'form-check form-check-inline';
        div.innerHTML = `
            <input class="form-check-input" type="checkbox" value="${sede.id}" id="sede_${sede.id}">
            <label class="form-check-label" for="sede_${sede.id}">
                ${sede.nombre}
            </label>
        `;
        container.appendChild(div);
    });
}

function manejarCambioPerfil() {
    const perfil = document.getElementById('perfil').value;
    const sedeSelect = document.getElementById('sede');
    const sedesMultiples = document.getElementById('sedesMultiplesContainer');
    
    if (!sedeSelect || !sedesMultiples) {
        console.error('Elementos no encontrados en el DOM');
        return;
    }
    
    if (perfil === 'supervisor') {
        sedeSelect.style.display = 'none';
        sedeSelect.removeAttribute('required');
        sedesMultiples.style.display = 'block';
    } else {
        sedeSelect.style.display = 'block';
        sedeSelect.setAttribute('required', 'required');
        sedesMultiples.style.display = 'none';
        // Limpiar checkboxes cuando no es supervisor
        document.querySelectorAll('#checkboxesSedes input[type="checkbox"]').forEach(cb => {
            cb.checked = false;
        });
    }
}

function abrirModalUsuario(usuario = null) {
    document.getElementById('formUsuario').reset();
    document.getElementById('usuarioId').value = '';
    
    // Configurar título del modal
    const modalTitulo = document.getElementById('modalUsuarioLabel');
    
    if (usuario) {
        // Modo edición
        modalTitulo.textContent = 'Editar Usuario';
        document.getElementById('usuarioId').value = usuario.id;
        document.getElementById('nombre').value = usuario.nombre;
        document.getElementById('celular').value = usuario.celular;
        document.getElementById('correo').value = usuario.correo;
        document.getElementById('identificacion').value = usuario.identificacion;
        document.getElementById('perfil').value = usuario.perfil;
        
        // Manejar sedes según el perfil
        if (usuario.perfil === 'supervisor') {
            // Para supervisor, configurar checkboxes múltiples
            const sedesAsignadas = usuario.sede ? usuario.sede.split(',') : [];
            document.querySelectorAll('#checkboxesSedes input[type="checkbox"]').forEach(cb => {
                cb.checked = sedesAsignadas.includes(cb.value);
            });
        } else {
            // Para otros perfiles, usar select individual
            document.getElementById('sede').value = usuario.sede;
        }
        
        // Aplicar cambio de perfil
        manejarCambioPerfil();
        
        // Limpiar el campo password para edición
        document.getElementById('password').value = '';
        document.getElementById('password').placeholder = 'Dejar vacío para mantener contraseña actual';
    } else {
        // Modo creación
        modalTitulo.textContent = 'Nuevo Usuario';
        document.getElementById('password').placeholder = 'Contraseña obligatoria';
        // Mostrar interfaz por defecto (sede individual)
        manejarCambioPerfil();
    }
    
    if (modalUsuario && modalUsuario.show) {
        modalUsuario.show();
    } else if (window.jQuery && window.jQuery.fn.modal) {
        window.jQuery('#modalUsuario').modal('show');
    } else {
        document.getElementById('modalUsuario').style.display = 'block';
    }
}

function cerrarModalUsuario() {
    if (modalUsuario && modalUsuario.hide) {
        modalUsuario.hide();
    } else if (window.jQuery && window.jQuery.fn.modal) {
        window.jQuery('#modalUsuario').modal('hide');
    } else {
        document.getElementById('modalUsuario').style.display = 'none';
    }
}

function guardarUsuario() {
    let id = document.getElementById('usuarioId').value;
    let password = document.getElementById('password').value;
    let correo = document.getElementById('correo').value;
    let perfil = document.getElementById('perfil').value;
    
    // Validar que el email no esté vacío
    if (!correo.trim()) {
        alert('El correo electrónico es obligatorio');
        return;
    }
    
    // Para nuevos usuarios, el password es obligatorio
    if (!id && !password.trim()) {
        alert('Para nuevos usuarios, la contraseña es obligatoria');
        document.getElementById('password').focus();
        return;
    }
    
    // Obtener sede según el perfil
    let sede;
    if (perfil === 'supervisor') {
        // Para supervisor, obtener sedes múltiples
        const sedesSeleccionadas = [];
        document.querySelectorAll('#checkboxesSedes input[type="checkbox"]:checked').forEach(cb => {
            sedesSeleccionadas.push(cb.value);
        });
        
        if (sedesSeleccionadas.length === 0) {
            alert('Debe seleccionar al menos una sede para el supervisor');
            return;
        }
        
        sede = sedesSeleccionadas.join(',');
    } else {
        // Para otros perfiles, usar sede individual
        sede = document.getElementById('sede').value;
        if (!sede) {
            alert('Debe seleccionar una sede');
            return;
        }
    }
    
    let data = {
        nombre: document.getElementById('nombre').value,
        celular: document.getElementById('celular').value,
        correo: correo,
        identificacion: document.getElementById('identificacion').value,
        sede: sede,
        perfil: perfil
    };
    
    // Solo incluir password si no está vacío (para permitir ediciones sin cambiar contraseña)
    if (password.trim()) {
        data.password = password;
        data.cambiarPassword = true;
    } else {
        data.cambiarPassword = false;
    }
    
    // Validar email duplicado antes de enviar
    validarEmailDuplicado(correo, id)
        .then(emailDisponible => {
            if (!emailDisponible) {
                alert('Ya existe un usuario registrado con este correo electrónico. Por favor, use otro email.');
                document.getElementById('correo').focus();
                return;
            }
            
            // Si el email está disponible, proceder con el guardado
            let url = '../back/usuarios' + (id ? '/' + id : '');
            let method = id ? 'PUT' : 'POST';
            
            // Mostrar loading en el botón
            const btnGuardar = document.getElementById('btnGuardarUsuario');
            const textoOriginal = btnGuardar.innerHTML;
            btnGuardar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Guardando...';
            btnGuardar.disabled = true;
            
            fetch(url, {
                method: method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            })
            .then(r => r.json())
            .then(resp => {
                if (resp.success) {
                    cerrarModalUsuario();
                    listarUsuarios();
                    
                    // Mostrar mensaje de éxito
                    const mensaje = id ? 'Usuario actualizado correctamente' : 'Usuario creado correctamente';
                    mostrarNotificacionUsuarios(mensaje, 'success');
                } else {
                    alert('Error: ' + (resp.error || 'No se pudo guardar'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error de conexión al guardar usuario');
            })
            .finally(() => {
                // Restaurar botón
                btnGuardar.innerHTML = textoOriginal;
                btnGuardar.disabled = false;
            });
        })
        .catch(error => {
            console.error('Error al validar email:', error);
            alert('Error al validar el correo electrónico');
        });
}

// Función para validar si el email ya existe
function validarEmailDuplicado(email, idUsuarioActual = null) {
    return fetch('../back/usuarios')
        .then(r => r.json())
        .then(usuarios => {
            // Buscar si existe otro usuario con el mismo email
            const usuarioExistente = usuarios.find(u => 
                u.correo.toLowerCase() === email.toLowerCase() && 
                u.id != idUsuarioActual // Excluir el usuario actual en caso de edición
            );
            
            return !usuarioExistente; // Retorna true si el email está disponible
        });
}

function editarUsuario(id) {
    fetch('../back/usuarios')
        .then(r => r.json())
        .then(data => {
            let usuario = data.find(u => u.id == id);
            abrirModalUsuario(usuario);
        });
}

function eliminarUsuario(id) {
    if (!confirm('¿Seguro que desea eliminar este usuario?')) return;
    fetch('../back/usuarios/' + id, { method: 'DELETE' })
        .then(r => r.json())
        .then(resp => {
            if (resp.success) listarUsuarios();
            else alert('Error al eliminar');
        });
}

// Función para mostrar notificaciones en usuarios
function mostrarNotificacionUsuarios(mensaje, tipo = 'info') {
    // Crear contenedor de notificaciones si no existe
    let contenedor = document.getElementById('notificaciones-container-usuarios');
    if (!contenedor) {
        contenedor = document.createElement('div');
        contenedor.id = 'notificaciones-container-usuarios';
        contenedor.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            max-width: 350px;
        `;
        document.body.appendChild(contenedor);
    }
    
    // Crear notificación
    const notificacion = document.createElement('div');
    const colorClases = {
        'success': 'alert-success',
        'info': 'alert-info',
        'warning': 'alert-warning',
        'error': 'alert-danger'
    };
    
    notificacion.className = `alert ${colorClases[tipo] || 'alert-info'} alert-dismissible fade show`;
    notificacion.style.cssText = `
        margin-bottom: 10px;
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        animation: slideInRight 0.3s ease-out;
    `;
    
    notificacion.innerHTML = `
        ${mensaje}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    `;
    
    // Agregar animación CSS si no existe
    if (!document.getElementById('notificacion-styles-usuarios')) {
        const style = document.createElement('style');
        style.id = 'notificacion-styles-usuarios';
        style.textContent = `
            @keyframes slideInRight {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOutRight {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    }
    
    contenedor.appendChild(notificacion);
    
    // Auto-remover después de 4 segundos
    setTimeout(() => {
        if (notificacion.parentNode) {
            notificacion.style.animation = 'slideOutRight 0.3s ease-in';
            setTimeout(() => {
                if (notificacion.parentNode) {
                    notificacion.remove();
                }
            }, 300);
        }
    }, 4000);
}
