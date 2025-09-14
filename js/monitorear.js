
function formatTiempo(segundos) {
  if (segundos <= 0) return '00:00:00';
  
  // Calcular unidades de tiempo
  const meses = Math.floor(segundos / (30 * 24 * 3600));
  const dias = Math.floor((segundos % (30 * 24 * 3600)) / (24 * 3600));
  const horas = Math.floor((segundos % (24 * 3600)) / 3600);
  const minutos = Math.floor((segundos % 3600) / 60);
  const segs = segundos % 60;
  
  // Construir el string de tiempo de forma inteligente
  let partes = [];
  
  if (meses > 0) {
    partes.push(`${meses} mes${meses > 1 ? 'es' : ''}`);
  }
  
  if (dias > 0) {
    partes.push(`${dias} día${dias > 1 ? 's' : ''}`);
  }
  
  // Si hay meses o días, solo mostrar horas sin minutos/segundos para no saturar
  if (meses > 0 || dias > 0) {
    if (horas > 0) {
      partes.push(`${horas}h`);
    }
    return partes.join(' ');
  }
  
  // Para períodos de menos de 24 horas, mostrar formato tradicional hh:mm:ss
  // Pero limitar a máximo 23:59:59 para tareas diarias
  const horasDisplay = Math.min(horas, 23);
  return `${horasDisplay.toString().padStart(2, '0')}:${minutos.toString().padStart(2, '0')}:${segs.toString().padStart(2, '0')}`;
}

function getFilaClass(segundos) {
  // Mejorar los rangos para períodos largos
  const unHora = 3600;
  const unDia = 24 * unHora;
  const unaSemana = 7 * unDia;
  
  if (segundos < 2 * unHora) return 'fila-roja'; // < 2 horas
  if (segundos < unDia) return 'fila-amarilla'; // < 1 día
  if (segundos < unaSemana) return 'fila-verde'; // < 1 semana
  return 'fila-verde'; // >= 1 semana
}

function ordenarTareas(tareas) {
  // Ordena: rojas primero, luego amarillas, luego verdes
  return tareas.sort((a, b) => {
    const getRank = s => s < 600 ? 0 : s < 3600 ? 1 : 2;
    return getRank(a.tiempoRestante) - getRank(b.tiempoRestante);
  });
}

function renderTablaMonitorear(tareas) {
  const tbody = document.querySelector('#tablaMonitorear tbody');
  tbody.innerHTML = '';
  
  // Destruir DataTable si existe
  if ($.fn.DataTable.isDataTable('#tablaMonitorear')) {
    $('#tablaMonitorear').DataTable().destroy();
  }
  
  tareas.forEach(t => {
    // Determinar acciones disponibles
    let accionesHtml = '';
    
    // Botón para ver observaciones (si existen)
    if (t.observaciones && t.observaciones.trim() !== '') {
      accionesHtml += `<button class="btn btn-info btn-sm me-1" onclick="verObservaciones(${t.id})" title="Ver observaciones">
        <i class="fas fa-eye"></i>
      </button>`;
    }
    
    // Botón para ver documento (si está finalizada y tiene documento)
    if (t.estado === 'Finalizada' && t.urldoc && t.urldoc.trim() !== '') {
      accionesHtml += `<button class="btn btn-success btn-sm me-1" onclick="verDocumento('${t.urldoc}')" title="Ver documento">
        <i class="fas fa-file-pdf"></i>
      </button>`;
    }
    
    // Botón para eliminar tarea asignada
    accionesHtml += `<button class="btn btn-danger btn-sm" onclick="eliminarTarea(${t.id})" title="Eliminar tarea">
      <i class="fas fa-trash"></i>
    </button>`;
    
    tbody.innerHTML += `
      <tr class="${getFilaClass(t.tiempoRestante)}" data-id="${t.id}">
        <td>${t.gestion}</td>
        <td>${t.dependencia}</td>
        <td>${t.descripcion}</td>
        <td>${t.estado}</td>
        <td class="fw-bold tiempo-restante">${formatTiempo(t.tiempoRestante)}</td>
        <td>
          ${t.observaciones && t.observaciones.trim() !== '' ? 
            `<button class="btn btn-outline-info btn-sm" onclick="verObservaciones(${t.id})">Ver</button>` : 
            '<span class="text-muted">Sin observaciones</span>'
          }
        </td>
        <td>
          ${t.estado === 'Finalizada' && t.urldoc && t.urldoc.trim() !== '' ? 
            `<button class="btn btn-outline-success btn-sm" onclick="verDocumento('${t.urldoc}')">Ver PDF</button>` : 
            '<span class="text-muted">No disponible</span>'
          }
        </td>
        <td class="text-center">
          <input type="checkbox" class="form-check-input chk-revisado bg-secondary" ${t.revisado ? 'checked' : ''} />
        </td>
        <td class="text-center">
          <input type="checkbox" class="form-check-input chk-verificado bg-secondary" ${t.verificado ? 'checked' : ''} ${t.revisado ? '' : 'disabled'} />
        </td>
        <td>${accionesHtml}</td>
      </tr>
    `;
  });
  
  // Inicializar DataTable después de llenar la tabla
  inicializarDataTable();
}

function inicializarDataTable() {
  // Agregar filtro personalizado por estado antes de inicializar DataTable
  $.fn.dataTable.ext.search.push(
    function(settings, data, dataIndex) {
      const filtroEstado = $('#filtroEstado').val();
      if (!filtroEstado) {
        return true; // Mostrar todas las filas si no hay filtro
      }
      
      const estadoTarea = data[3]; // Columna de estado (índice 3)
      return estadoTarea === filtroEstado;
    }
  );
  
  $('#tablaMonitorear').DataTable({
    responsive: true,
    language: {
      processing: "Procesando...",
      search: "Buscar:",
      lengthMenu: "Mostrar _MENU_ tareas",
      info: "Mostrando tareas del _START_ al _END_ de un total de _TOTAL_ tareas",
      infoEmpty: "Mostrando tareas del 0 al 0 de un total de 0 tareas",
      infoFiltered: "(filtrado de un total de _MAX_ tareas)",
      infoPostFix: "",
      loadingRecords: "Cargando...",
      zeroRecords: "No se encontraron tareas",
      emptyTable: "No hay tareas disponibles",
      paginate: {
        first: "Primero",
        previous: "Anterior", 
        next: "Siguiente",
        last: "Último"
      },
      aria: {
        sortAscending: ": Activar para ordenar la columna de manera ascendente",
        sortDescending: ": Activar para ordenar la columna de manera descendente"
      }
    },
    pageLength: 25,
    lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todas"]],
    order: [[3, 'desc'], [4, 'asc']], // Ordenar por estado (desc para "Iniciada" primero) y luego por tiempo restante
    columnDefs: [
      {
        targets: [7,8,9], // Revisar, Verificar, Acciones
        orderable: false,
        searchable: false
      },
      {
        targets: [3], // Columna de estado - orden personalizado
        type: 'string',
        render: function(data, type, row) {
          if (type === 'type' || type === 'sort') {
            // Orden personalizado: Iniciada > Asignado > Finalizada
            const orden = { 'Iniciada': 3, 'Asignado': 2, 'Finalizada': 1 };
            return orden[data] || 0;
          }
          return data;
        }
      },
      {
        targets: [4], // Columna de tiempo restante
        type: 'string'
      }
    ],
    dom: '<"row"<"col-sm-6"l><"col-sm-6"f>>' +
         '<"row"<"col-sm-12"tr>>' +
         '<"row"<"col-sm-5"i><"col-sm-7"p>>',
    autoWidth: false
  });
}

// Función para ver observaciones
function verObservaciones(tareaId) {
  // Buscar la tarea en el array local
  const tarea = tareas.find(t => t.id === tareaId);
  if (!tarea || !tarea.observaciones) {
    alert('No hay observaciones disponibles para esta tarea.');
    return;
  }
  
  document.getElementById('contenidoObservaciones').innerHTML = `
    <div class="card">
      <div class="card-header">
        <h6 class="mb-0">Tarea: ${tarea.gestion} - ${tarea.dependencia}</h6>
      </div>
      <div class="card-body">
        <p style="white-space: pre-wrap;">${tarea.observaciones}</p>
      </div>
    </div>
  `;
  
  const modal = new bootstrap.Modal(document.getElementById('modalObservaciones'));
  modal.show();
}

// Función para ver documento
function verDocumento(urlDoc) {
  if (!urlDoc || urlDoc.trim() === '') {
    alert('No hay documento disponible.');
    return;
  }
  
  // Abrir el documento en una nueva ventana
  window.open(urlDoc, '_blank');
}

// Variables globales para la eliminación
let tareaAEliminar = null;

// Función para eliminar tarea
function eliminarTarea(tareaId) {
  tareaAEliminar = tareaId;
  const modal = new bootstrap.Modal(document.getElementById('modalEliminarTarea'));
  modal.show();
}

// Función para confirmar eliminación
function confirmarEliminacion() {
  if (!tareaAEliminar) return;
  
  fetch(`../back/monitorear/eliminar-tarea/${tareaAEliminar}`, {
    method: 'DELETE',
    headers: {
      'Content-Type': 'application/json'
    }
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      alert('Tarea eliminada correctamente.');
      // Actualizar la tabla
      const empleadoId = document.getElementById('selectEmpleadoMonitorear').value;
      if (empleadoId) {
        document.getElementById('btnBuscarMonitorear').click();
      }
    } else {
      alert('Error al eliminar la tarea: ' + (data.error || 'Error desconocido'));
    }
  })
  .catch(error => {
    console.error('Error:', error);
    alert('Error al eliminar la tarea.');
  })
  .finally(() => {
    const modal = bootstrap.Modal.getInstance(document.getElementById('modalEliminarTarea'));
    modal.hide();
    tareaAEliminar = null;
  });
}

document.addEventListener('DOMContentLoaded', function() {
  // Inicializar Select2 para empleados
  $('#selectEmpleadoMonitorear').select2({
    theme: 'bootstrap-5',
    placeholder: 'Buscar empleado...',
    allowClear: true,
    width: '100%',
    language: {
      noResults: function() {
        return "No se encontraron empleados";
      },
      searching: function() {
        return "Buscando...";
      },
      inputTooShort: function() {
        return "Escriba para buscar empleados";
      }
    },
    templateResult: function(empleado) {
      if (!empleado.id) {
        return empleado.text;
      }
      
      // Template personalizado para mostrar información del empleado
      var $empleado = $(
        '<div class="select2-result-empleado">' +
          '<div class="select2-result-empleado__avatar">' +
            '<i class="fas fa-user"></i>' +
          '</div>' +
          '<div class="select2-result-empleado__meta">' +
            '<div class="select2-result-empleado__title">' + empleado.text + '</div>' +
          '</div>' +
        '</div>'
      );
      
      return $empleado;
    },
    templateSelection: function(empleado) {
      if (!empleado.id) {
        return empleado.text;
      }
      return empleado.text;
    }
  });

  // Llenar select de empleados desde backend
  const select = document.getElementById('selectEmpleadoMonitorear');
  fetch('../back/monitorear/empleados')
    .then(r => r.json())
    .then(empleados => {
      empleados.forEach(e => {
        const opt = document.createElement('option');
        opt.value = e.id;
        opt.textContent = e.nombre;
        select.appendChild(opt);
      });
      
      // Actualizar Select2 después de agregar las opciones
      $('#selectEmpleadoMonitorear').trigger('change');
    });

  document.getElementById('btnAtras').onclick = function() {
    window.location.href = 'dashboard.php';
  };

  // Configurar evento para el botón de confirmar eliminación
  document.getElementById('btnConfirmarEliminar').addEventListener('click', confirmarEliminacion);

  // Configurar filtro por estado
  document.getElementById('filtroEstado').addEventListener('change', function() {
    const estadoSeleccionado = this.value;
    const infoFiltros = document.getElementById('infoFiltros');
    const textoFiltro = document.getElementById('textoFiltro');
    
    if ($.fn.DataTable.isDataTable('#tablaMonitorear')) {
      const table = $('#tablaMonitorear').DataTable();
      table.draw();
      
      // Mostrar información del filtro
      if (estadoSeleccionado) {
        const info = table.page.info();
        textoFiltro.textContent = `Mostrando solo tareas "${estadoSeleccionado}" (${info.recordsDisplay} de ${info.recordsTotal} tareas)`;
        infoFiltros.classList.remove('d-none');
        
        // Cambiar color del select para indicar filtro activo
        this.classList.add('border-primary', 'bg-light');
      } else {
        infoFiltros.classList.add('d-none');
        this.classList.remove('border-primary', 'bg-light');
      }
    }
  });

  // Configurar botón de limpiar filtros
  document.getElementById('btnLimpiarFiltros').addEventListener('click', function() {
    // Limpiar select de estado
    const filtroEstado = document.getElementById('filtroEstado');
    filtroEstado.value = '';
    filtroEstado.classList.remove('border-primary', 'bg-light');
    
    // Ocultar info de filtros
    document.getElementById('infoFiltros').classList.add('d-none');
    
    // Limpiar buscador de DataTable
    if ($.fn.DataTable.isDataTable('#tablaMonitorear')) {
      const table = $('#tablaMonitorear').DataTable();
      table.search('').draw();
    }
    
    // Mostrar notificación
    mostrarNotificacionMonitorear('✨ Filtros limpiados - Mostrando todas las tareas', 'success');
  });

  let tareas = [];
  let interval = null;
  document.getElementById('btnBuscarMonitorear').onclick = function() {
    const empleadoId = $('#selectEmpleadoMonitorear').val(); // Usar jQuery para Select2
    if (!empleadoId) return alert('Seleccione un empleado');
    
    // Mostrar loader y deshabilitar botón
    const btnText = document.getElementById('btnText');
    const btnLoader = document.getElementById('btnLoader');
    const btnBuscar = document.getElementById('btnBuscarMonitorear');
    
    btnText.textContent = 'Cargando...';
    btnLoader.classList.remove('d-none');
    btnBuscar.disabled = true;
    
    fetch('../back/monitorear/tareas/' + empleadoId)
      .then(r => r.json())
      .then(data => {
        tareas = ordenarTareas(data);
        renderTablaMonitorear(tareas);
        if (interval) clearInterval(interval);
        interval = setInterval(() => {
          tareas.forEach(t => t.tiempoRestante = Math.max(0, t.tiempoRestante - 1));
          // Actualizar solo el contenido de las celdas de tiempo sin destruir DataTable
          actualizarTiemposEnTabla(ordenarTareas(tareas));
        }, 1000);
      })
      .catch(error => {
        console.error('Error:', error);
        alert('Error al cargar las tareas');
      })
      .finally(() => {
        // Ocultar loader y rehabilitar botón
        btnText.textContent = 'Buscar';
        btnLoader.classList.add('d-none');
        btnBuscar.disabled = false;
      });
  };

  // Delegación de eventos para checkboxes revisado / verificado
  const tbody = document.querySelector('#tablaMonitorear tbody');
  tbody.addEventListener('change', function(e) {
    const target = e.target;
    if (target.classList.contains('chk-revisado') || target.classList.contains('chk-verificado')) {
      const row = target.closest('tr');
      const tareaId = parseInt(row.getAttribute('data-id'), 10);
      if (!tareaId) return;

      const tareaObj = tareas.find(t => t.id === tareaId);
      if (!tareaObj) return;

      const payload = {};
      let endpoint = `../back/monitorear/actualizar-flags/${tareaId}`;
      let revert = false;

      if (target.classList.contains('chk-revisado')) {
        payload.revisado = target.checked ? 1 : 0;
        // Si se desmarca revisado, también desmarcar y deshabilitar verificado en UI inmediatamente
        if (payload.revisado === 0) {
          const verif = row.querySelector('.chk-verificado');
            if (verif) {
              verif.checked = false;
              verif.disabled = true;
            }
        }
      } else if (target.classList.contains('chk-verificado')) {
        // Verificar que revisado esté activo
        const revisadoChk = row.querySelector('.chk-revisado');
        if (!revisadoChk || !revisadoChk.checked) {
          mostrarNotificacionMonitorear('Debe marcar Revisar antes de Verificar', 'warning');
          target.checked = false;
          return;
        }
        payload.verificado = target.checked ? 1 : 0;
      }

      // Deshabilitar mientras se procesa
      target.disabled = true;
      fetch(endpoint, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      })
      .then(r => r.json())
      .then(data => {
        if (!data.success) {
          revert = true;
          mostrarNotificacionMonitorear(data.error || 'Error al actualizar', 'error');
        } else {
          // Actualizar objeto local y UI coherente
          if (typeof data.revisado !== 'undefined') {
            tareaObj.revisado = data.revisado;
            const verifChk = row.querySelector('.chk-verificado');
            if (verifChk) {
              verifChk.disabled = data.revisado !== 1;
              if (data.revisado !== 1) {
                verifChk.checked = false;
                tareaObj.verificado = 0;
              }
            }
          }
          if (typeof data.verificado !== 'undefined') {
            tareaObj.verificado = data.verificado;
          }
          mostrarNotificacionMonitorear('Actualizado', 'success');
        }
      })
      .catch(err => {
        console.error(err);
        revert = true;
        mostrarNotificacionMonitorear('Error de red', 'error');
      })
      .finally(() => {
        // Revertir UI si fallo
        if (revert) {
          if (target.classList.contains('chk-revisado')) {
            target.checked = !!tareaObj.revisado;
            const verifChk = row.querySelector('.chk-verificado');
            if (verifChk) {
              verifChk.disabled = tareaObj.revisado !== 1;
              verifChk.checked = !!tareaObj.verificado;
            }
          } else if (target.classList.contains('chk-verificado')) {
            target.checked = !!tareaObj.verificado;
          }
        }
        target.disabled = false;
      });
    }
  });

  function actualizarTiemposEnTabla(tareasOrdenadas) {
    const tabla = $('#tablaMonitorear').DataTable();
    if (tabla) {
      // Actualizar solo las celdas de tiempo sin reordenar toda la tabla
      tabla.rows().every(function(index) {
        const tarea = tareasOrdenadas[index];
        if (tarea) {
          const row = this.node();
          const celdaTiempo = row.querySelector('.tiempo-restante');
          if (celdaTiempo) {
            celdaTiempo.textContent = formatTiempo(tarea.tiempoRestante);
            // Actualizar clase de fila según el tiempo
            row.className = row.className.replace(/fila-(roja|amarilla|verde)/, '');
            row.classList.add(getFilaClass(tarea.tiempoRestante));
          }
        }
      });
    }
  }
});

// Función para mostrar notificaciones en monitorear
function mostrarNotificacionMonitorear(mensaje, tipo = 'info') {
  // Crear contenedor de notificaciones si no existe
  let contenedor = document.getElementById('notificaciones-container-monitorear');
  if (!contenedor) {
    contenedor = document.createElement('div');
    contenedor.id = 'notificaciones-container-monitorear';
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
  if (!document.getElementById('notificacion-styles-monitorear')) {
    const style = document.createElement('style');
    style.id = 'notificacion-styles-monitorear';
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
  
  // Auto-remover después de 3 segundos
  setTimeout(() => {
    if (notificacion.parentNode) {
      notificacion.style.animation = 'slideOutRight 0.3s ease-in';
      setTimeout(() => {
        if (notificacion.parentNode) {
          notificacion.remove();
        }
      }, 300);
    }
  }, 3000);
}
