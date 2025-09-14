// Dependencias por gestión
const dependenciasPorGestion = {
  'administrativa': [
    'BASE DE DATOS DE PROPIETARIOS Y RESIDENTES',
    'ORGANOS DIRECTIVOS',
    'REQUISITOS  LEGALES',
    'BASES DE DATOS DE CONTROL OPERATIVO'
  ],
  'operativa': [
    'INVENTARIO FISICO ACTUALIZADO TRIMESTRALMENTE',
    'CONTROL INDIVIDUAL DE CONTRATOS',
    'CONTRATOS PERMANETES',
    'COMTRATOS DE MANTENIMIENTOS',
    'COMTRATOS DE OBRAS',
    'COTIZACIONES',
    'RECICLAJE',
    'CORRESPONDENCIA GENERAL',
    'MANTENIMIENTOS PREVENTIVOS',
    'MANTENIMIENTOS CORRECTIVOS',
    'USO DE AREAS COMUNES',
    'CONSTRUCTORA'
  ],
  'contable': [
    'CONTABILIDAD MENSUAL',
    'GESTION DE CARTERA',
    'MANEJO DE DEPOSITOS POR GARANTIA',
    'SOFTWARE CONTABLE',
    'FORMATOS DE CONTABILIDAD'
  ],
  'convivencia': [
    'Convivencia - Comité de convivencia',
    'Convivencia - Seguimiento a novedades',
    'Multas y sanciones',
    'Actividades de convivencia'
  ],
  'sst': [
    'SG -SST'
  ]
};

document.addEventListener('DOMContentLoaded', function() {
  // ...existing code...
  // Cargar dependencias al cambiar gestión
  const selectGestion = document.querySelector('#formTarea select[name="gestion"]');
  const selectDependencia = document.querySelector('#formTarea select[name="dependencia"]');
  if (selectGestion && selectDependencia) {
    selectGestion.addEventListener('change', function() {
      cargarDependenciasPorGestion(this.value);
    });
    // Si hay un valor inicial, cargar dependencias
    if (selectGestion.value) cargarDependenciasPorGestion(selectGestion.value);
  }
});

function cargarDependenciasPorGestion(gestion) {
  const selectDependencia = document.querySelector('#formTarea select[name="dependencia"]');
  if (!selectDependencia) return;
  selectDependencia.innerHTML = '';
  const opciones = dependenciasPorGestion[gestion] || [];
  opciones.forEach(dep => {
    const opt = document.createElement('option');
    opt.value = dep;
    opt.textContent = dep;
    selectDependencia.appendChild(opt);
  });
}
let modalTarea;
let tareaEditando = null;
let tablaDataTable = null; // Variable para almacenar la instancia de DataTable

document.addEventListener('DOMContentLoaded', function() {
    // Inicializar modal Bootstrap
    const modalEl = document.getElementById('modalTarea');
    if (window.bootstrap && bootstrap.Modal) {
        modalTarea = new bootstrap.Modal(modalEl);
    } else if (window.jQuery && window.jQuery.fn.modal) {
        modalTarea = $(modalEl);
    }

    listarTareas();

    // Botón para nueva tarea (debes tener un botón con id btnNuevaTarea)
    const btnNueva = document.getElementById('btnNuevaTarea');
    if (btnNueva) {
        btnNueva.onclick = function() {
            abrirModalTarea();
        };
    }

    document.getElementById('formTarea').onsubmit = function(e) {
        e.preventDefault();
        guardarTarea();
    };
});

function listarTareas() {
    fetch('../back/tareas')
        .then(async r => {
            const text = await r.text();
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error('Respuesta no es JSON válido:', text);
                alert('Error al obtener tareas: respuesta no válida del backend.');
                return;
            }
            
            // Si DataTable ya existe, destruirlo
            if (tablaDataTable) {
                tablaDataTable.destroy();
                tablaDataTable = null;
            }
            
            let tbody = document.querySelector('#tablaTareas tbody');
            console.log(data);
            if (!tbody) return;
            tbody.innerHTML = '';
            
            data.forEach(t => {
                let color = '';
                switch (t.gestion) {
                  case 'administrativa': color = 'table-primary'; break;
                  case 'operativa': color = 'table-success'; break;
                  case 'contable': color = 'table-warning'; break;
                  case 'convivencia': color = 'table-info'; break;
                  case 'sst': color = 'table-danger'; break;
                }
                let tr = document.createElement('tr');
                tr.className = color;
                tr.innerHTML = `
                    <td>${t.gestion || ''}</td>
                    <td>${t.dependencia || ''}</td>
                    <td>${t.descripcion || ''}</td>
                    <td>${t.periodo || ''}</td>
                    <td>${t.estado == 1 ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-secondary">Inactivo</span>'}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-sm btn-primary me-1 btn-editar-tarea" data-id="${t.id}"><i class="bi bi-pencil"></i> Editar</button>
                        <button type="button" class="btn btn-sm btn-danger btn-eliminar-tarea" data-id="${t.id}"><i class="bi bi-trash"></i> Eliminar</button>
                    </td>
                `;
                tbody.appendChild(tr);
            });
            
            // Inicializar DataTables después de llenar los datos
            inicializarDataTable();
            
            // Eventos dinámicos
            document.querySelectorAll('.btn-editar-tarea').forEach(btn => {
                btn.onclick = function() {
                    editarTarea(this.getAttribute('data-id'));
                };
            });
            document.querySelectorAll('.btn-eliminar-tarea').forEach(btn => {
                btn.onclick = function() {
                    eliminarTarea(this.getAttribute('data-id'));
                };
            });
        });
}

function inicializarDataTable() {
    // Verificar que jQuery y DataTables estén disponibles
    if (typeof $ !== 'undefined' && $.fn.DataTable) {
        tablaDataTable = $('#tablaTareas').DataTable({
            responsive: true,
            language: {
                url: 'https://cdn.datatables.net/plug-ins/1.13.6/i18n/es-ES.json'
            },
            order: [[0, 'asc']],
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
            columnDefs: [
                {
                    targets: -1, // Última columna (Acciones)
                    orderable: false,
                    searchable: false
                },
                {
                    targets: 4, // Columna Estado
                    orderable: false
                }
            ],
            dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
                 '<"row"<"col-sm-12"tr>>' +
                 '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
            drawCallback: function() {
                // Re-asignar eventos después de cada redibujado de la tabla
                document.querySelectorAll('.btn-editar-tarea').forEach(btn => {
                    btn.onclick = function() {
                        editarTarea(this.getAttribute('data-id'));
                    };
                });
                document.querySelectorAll('.btn-eliminar-tarea').forEach(btn => {
                    btn.onclick = function() {
                        eliminarTarea(this.getAttribute('data-id'));
                    };
                });
            }
        });
    } else {
        console.error('jQuery o DataTables no están disponibles');
    }
}

function abrirModalTarea(tarea = null) {
    tareaEditando = tarea;
    const form = document.getElementById('formTarea');
    form.reset();
    if (tarea) {
        // Asume que los campos del modal tienen name igual a la propiedad
        for (let key in tarea) {
            if (form.elements[key]) {
                form.elements[key].value = tarea[key];
            }
        }
        // Estado: 1=Activo, 0=Inactivo
        if (form.elements['estado']) {
            form.elements['estado'].value = tarea.estado == 1 ? 'Activo' : 'Inactivo';
        }
        document.getElementById('modalTareaLabel').textContent = 'Editar Tarea';
    } else {
        document.getElementById('modalTareaLabel').textContent = 'Nueva Tarea';
    }
    if (modalTarea && modalTarea.show) {
        modalTarea.show();
    } else if (window.jQuery && window.jQuery.fn.modal) {
        window.jQuery('#modalTarea').modal('show');
    } else {
        document.getElementById('modalTarea').style.display = 'block';
    }
}

function guardarTarea() {
    const form = document.getElementById('formTarea');
    const data = {
        gestion: form.elements['gestion'].value,
        dependencia: form.elements['dependencia'].value,
        az: form.elements['az'].value,
        contenido: form.elements['contenido'].value,
        tipo: form.elements['tipo'].value,
        descripcion: form.elements['descripcion'].value,
        periodo: form.elements['periodo'].value,
        estado: form.elements['estado'].value === 'Activo' ? 1 : 0
    };
    let url = '../back/tareas';
    let method = 'POST';
    if (tareaEditando && tareaEditando.id) {
        url += '/' + tareaEditando.id;
        method = 'PUT';
    }
    fetch(url, {
        method: method,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    })
    .then(r => r.json())
    .then(resp => {
        if (resp.success) {
            cerrarModalTarea();
            // Recargar datos y reinicializar DataTable
            listarTareas();
        } else {
            alert('Error: ' + (resp.error || 'No se pudo guardar'));
        }
    });
}

function editarTarea(id) {
    fetch('../back/tareas')
        .then(r => r.json())
        .then(data => {
            let tarea = data.find(t => t.id == id);
            abrirModalTarea(tarea);
        });
}

function eliminarTarea(id) {
    if (!confirm('¿Seguro que desea eliminar esta tarea?')) return;
    fetch('../back/tareas/' + id, { method: 'DELETE' })
        .then(r => r.json())
        .then(resp => {
            if (resp.success) {
                // Recargar datos y reinicializar DataTable
                listarTareas();
            } else {
                alert('Error al eliminar');
            }
        });
}

function cerrarModalTarea() {
    if (modalTarea && modalTarea.hide) {
        modalTarea.hide();
    } else if (window.jQuery && window.jQuery.fn.modal) {
        window.jQuery('#modalTarea').modal('hide');
    } else {
        document.getElementById('modalTarea').style.display = 'none';
    }
    tareaEditando = null;
}
