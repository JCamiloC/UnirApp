let modalSede;
document.addEventListener('DOMContentLoaded', function() {
    listarSedes();

    // Inicializar modal Bootstrap
    const modalEl = document.getElementById('modalSede');
    if (window.bootstrap && bootstrap.Modal) {
        modalSede = new bootstrap.Modal(modalEl);
    } else if (window.jQuery && window.jQuery.fn.modal) {
        modalSede = $(modalEl);
    }

    document.getElementById('btnNuevaSede').onclick = function() {
        abrirModalSede();
    };
    document.getElementById('btnCancelarSede').onclick = function() {
        cerrarModalSede();
    };
    document.getElementById('formSede').onsubmit = function(e) {
        e.preventDefault();
        guardarSede();
    };
});

function listarSedes() {
    fetch('../back/sedes', { method: 'GET' })
        .then(r => r.json())
        .then(data => {
            let tbody = document.querySelector('#tablaSedes tbody');
            tbody.innerHTML = '';
            data.forEach(s => {
                let tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${s.nombre}</td>
                    <td>${s.fechaCreacion || ''}</td>
                    <td>${s.usuario || ''}</td>
                    <td>${s.fechaModificacion || ''}</td>
                    <td><span class="badge ${s.estado == 1 ? 'bg-success' : 'bg-secondary'}">${s.estado == 1 ? 'Activo' : 'Inactivo'}</span></td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-primary me-1 btn-editar-sede" data-id="${s.id}"><i class="bi bi-pencil"></i> Editar</button>
                        <button type="button" class="btn btn-sm btn-danger btn-eliminar-sede" data-id="${s.id}"><i class="bi bi-trash"></i> Eliminar</button>
                    </td>
                `;
                tbody.appendChild(tr);
            });

            // Asignar eventos a los nuevos botones
            document.querySelectorAll('.btn-editar-sede').forEach(btn => {
                btn.onclick = function() {
                    editarSede(this.getAttribute('data-id'));
                };
            });
            document.querySelectorAll('.btn-eliminar-sede').forEach(btn => {
                btn.onclick = function() {
                    eliminarSede(this.getAttribute('data-id'));
                };
            });
        });
}

function abrirModalSede(sede = null) {
    document.getElementById('formSede').reset();
    document.getElementById('sedeId').value = '';
    if (sede) {
        document.getElementById('sedeId').value = sede.id;
        document.getElementById('nombre').value = sede.nombre;
        document.getElementById('estado').value = sede.estado;
    }
    if (modalSede && modalSede.show) {
        modalSede.show();
    } else if (window.jQuery && window.jQuery.fn.modal) {
        window.jQuery('#modalSede').modal('show');
    } else {
        document.getElementById('modalSede').style.display = 'block';
    }
}

function cerrarModalSede() {
    if (modalSede && modalSede.hide) {
        modalSede.hide();
    } else if (window.jQuery && window.jQuery.fn.modal) {
        window.jQuery('#modalSede').modal('hide');
    } else {
        document.getElementById('modalSede').style.display = 'none';
    }
}

function guardarSede() {
    let id = document.getElementById('sedeId').value;
    let nombre = document.getElementById('nombre').value.trim();
    let estado = document.getElementById('estado').value;
    
    // Validaciones básicas
    if (!nombre) {
        alert('El nombre de la sede es requerido');
        return;
    }
    
    let data = {
        nombre: nombre,
        estado: estado
    };
    
    let url = '../back/sedes' + (id ? '/' + id : '');
    let method = id ? 'PUT' : 'POST';
    
    // Mostrar loading en el botón
    const btnGuardar = document.getElementById('btnGuardarSede');
    const textoOriginal = btnGuardar.textContent;
    btnGuardar.disabled = true;
    btnGuardar.textContent = 'Guardando...';
    
    fetch(url, {
        method: method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(r => {
        if (!r.ok) {
            throw new Error('Error en la respuesta del servidor: ' + r.status);
        }
        return r.json();
    })
    .then(resp => {
        if (resp.success) {
            alert(resp.message || (id ? 'Sede actualizada exitosamente' : 'Sede creada exitosamente'));
            cerrarModalSede();
            listarSedes();
        } else {
            alert('Error: ' + (resp.error || 'No se pudo guardar la sede'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error de conexión: ' + error.message);
    })
    .finally(() => {
        // Restaurar botón
        btnGuardar.disabled = false;
        btnGuardar.textContent = textoOriginal;
    });
}

function editarSede(id) {
    fetch('../back/sedes')
        .then(r => r.json())
        .then(data => {
            let sede = data.find(s => s.id == id);
            abrirModalSede(sede);
        });
}

function eliminarSede(id) {
    if (!confirm('¿Seguro que desea eliminar esta sede?\n\nEsta acción la marcará como inactiva.')) return;
    
    fetch('../back/sedes/' + id, { method: 'DELETE' })
        .then(r => {
            if (!r.ok) {
                throw new Error('Error en la respuesta del servidor: ' + r.status);
            }
            return r.json();
        })
        .then(resp => {
            if (resp.success) {
                alert(resp.message || 'Sede eliminada exitosamente');
                listarSedes();
            } else {
                alert('Error al eliminar: ' + (resp.error || 'Error desconocido'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error de conexión: ' + error.message);
        });
}
