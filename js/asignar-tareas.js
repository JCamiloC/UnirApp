
let empleados = [];
let tareas = [];

function renderSelectOptions(arr, select, labelKey, valueKey) {
  // Para empleados, preservar la opción "TODOS LOS EMPLEADOS"
  if (select.id === 'selectEmpleado' && select.querySelector('option[value="todos"]')) {
    // Solo agregar los empleados individuales después de "TODOS"
    arr.forEach((val, idx) => {
      let text = labelKey ? val[labelKey] : val;
      // Si hay información de sede, mostrarla
      if (val.sede && val.sede.trim() !== '') {
        text += ` (${val.sede})`;
      }
      let value = valueKey ? val[valueKey] : idx;
      let option = document.createElement('option');
      option.value = value;
      option.textContent = text;
      select.appendChild(option);
    });
  } else if (select.id === 'selectTarea' && select.querySelector('option[value="todas"]')) {
    // Solo agregar las tareas individuales después de "TODAS"
    arr.forEach((val, idx) => {
      let text = labelKey ? val[labelKey] : val;
      let value = valueKey ? val[valueKey] : idx;
      let option = document.createElement('option');
      option.value = value;
      option.textContent = text;
      select.appendChild(option);
    });
  } else {
    select.innerHTML = '';
    arr.forEach((val, idx) => {
      let text = labelKey ? val[labelKey] : val;
      if (select.id === 'selectEmpleado' && val.sede && val.sede.trim() !== '') {
        text += ` (${val.sede})`;
      }
      let value = valueKey ? val[valueKey] : idx;
      let option = document.createElement('option');
      option.value = value;
      option.textContent = text;
      select.appendChild(option);
    });
  }
}

function calcularFechaFin(fechaInicio, periodo) {
  const fecha = new Date(fechaInicio);
  
  switch(periodo.toLowerCase()) {
    case 'diario':
      fecha.setDate(fecha.getDate() + 1);
      break;
    case 'semanal':
      fecha.setDate(fecha.getDate() + 7);
      break;
    case 'quincenal':
      fecha.setDate(fecha.getDate() + 15);
      break;
    case 'mensual':
      fecha.setMonth(fecha.getMonth() + 1);
      break;
    case 'bimestral':
      fecha.setMonth(fecha.getMonth() + 2);
      break;
    case 'trimestral':
      fecha.setMonth(fecha.getMonth() + 3);
      break;
    case 'cuatrimestral':
      fecha.setMonth(fecha.getMonth() + 4);
      break;
    case 'semestral':
      fecha.setMonth(fecha.getMonth() + 6);
      break;
    case 'anual':
      fecha.setFullYear(fecha.getFullYear() + 1);
      break;
    default:
      fecha.setDate(fecha.getDate() + 1);
  }
  
  return fecha.toISOString().split('T')[0];
}

function mostrarPreviewTarea(tareaId) {
  if (!tareaId || tareaId === 'todas') {
    document.getElementById('previewTarea').style.display = 'none';
    
    // Siempre ocultar el campo fecha fin ya que se calcula automáticamente
    const fechaFinContainer = document.getElementById('fechaFinContainer');
    fechaFinContainer.style.display = 'none';
    return;
  }
  
  // Siempre ocultar el campo fecha fin ya que se calcula automáticamente
  const fechaFinContainer = document.getElementById('fechaFinContainer');
  fechaFinContainer.style.display = 'none';
  
  fetch('../back/tareas/' + tareaId)
    .then(r => r.json())
    .then(t => {
      if (!t) {
        document.getElementById('previewTarea').style.display = 'none';
        return;
      }
      document.getElementById('previewTarea').style.display = 'block';
      document.getElementById('previewTitulo').textContent = t.tipo + ' - ' + t.descripcion.substring(0, 30) + '...';
      document.getElementById('previewGestion').textContent = t.gestion;
      document.getElementById('previewDependencia').textContent = t.dependencia;
      document.getElementById('previewAz').textContent = t.az;
      document.getElementById('previewContenido').textContent = t.contenido;
      document.getElementById('previewTipo').textContent = t.tipo;
      document.getElementById('previewDescripcion').textContent = t.descripcion;
      document.getElementById('previewPeriodo').textContent = t.periodo + ' días (automático)';
      document.getElementById('previewEstado').textContent = t.estado == 1 ? 'Activo' : 'Inactivo';
    });
}

function actualizarFechaFinSegunPeriodo(periodo) {
  const fechaInicio = document.getElementById('fechaInicio').value;
  if (fechaInicio && periodo) {
    const fechaFin = calcularFechaFin(fechaInicio, periodo);
    document.getElementById('fechaFin').value = fechaFin;
  }
}

document.addEventListener('DOMContentLoaded', function() {
  // Inicializar Select2 para empleados PRIMERO
  $('#selectEmpleado').select2({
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

  // Inicializar Select2 para tareas PRIMERO
  $('#selectTarea').select2({
    theme: 'bootstrap-5',
    placeholder: 'Buscar tarea...',
    allowClear: true,
    width: '100%',
    language: {
      noResults: function() {
        return "No se encontraron tareas";
      },
      searching: function() {
        return "Buscando...";
      },
      inputTooShort: function() {
        return "Escriba para buscar tareas";
      }
    },
    templateResult: function(tarea) {
      if (!tarea.id) {
        return tarea.text;
      }
      
      // Buscar los datos completos de la tarea
      const tareaCompleta = tareas.find(t => t.id == tarea.id);
      if (!tareaCompleta) {
        return tarea.text;
      }
      
      var $tarea = $(
        '<div class="select2-result-tarea">' +
          '<div class="select2-result-tarea__meta">' +
            '<div class="select2-result-tarea__title">' + tareaCompleta.contenido + '</div>' +
            '<div class="select2-result-tarea__description">' +
              '<small class="text-muted">' +
                '<strong>Gestión:</strong> ' + tareaCompleta.gestion + ' | ' +
                '<strong>Dependencia:</strong> ' + tareaCompleta.dependencia + ' | ' +
                '<strong>Periodo:</strong> ' + tareaCompleta.periodo +
              '</small>' +
            '</div>' +
          '</div>' +
        '</div>'
      );
      
      return $tarea;
    },
    templateSelection: function(tarea) {
      if (!tarea.id) {
        return tarea.text;
      }
      return tarea.text;
    }
  });

  // Cargar empleados DESPUÉS de inicializar Select2
  fetch('../back/empleados')
    .then(r => r.json())
    .then(data => {
      empleados = data;
      renderSelectOptions(empleados, document.getElementById('selectEmpleado'), 'nombre', 'id');
      // Actualizar Select2 después de agregar las opciones
      $('#selectEmpleado').trigger('change');
    });

  // Cargar tareas DESPUÉS de inicializar Select2
  fetch('../back/tareas-activas')
    .then(r => r.json())
    .then(data => {
      tareas = data;
      renderSelectOptions(tareas, document.getElementById('selectTarea'), 'contenido', 'id');
      // Actualizar Select2 después de agregar las opciones
      $('#selectTarea').trigger('change');
      
      if (tareas.length > 0) {
        $('#selectTarea').val(tareas[0].id).trigger('change');
        mostrarPreviewTarea(tareas[0].id);
        // Calcular fecha fin automáticamente para la primera tarea
        const fechaInicio = document.getElementById('fechaInicio').value;
        if (fechaInicio && tareas[0].periodo) {
          actualizarFechaFinSegunPeriodo(tareas[0].periodo);
        }
      }
    });

  $('#selectTarea').on('change', function() {
    mostrarPreviewTarea(this.value);
  });

  // Agregar evento para manejar cambios en el selector de empleados
  $('#selectEmpleado').on('change', function() {
    // Re-evaluar la visibilidad del campo fecha fin
    const tareaSeleccionada = $('#selectTarea').val();
    mostrarPreviewTarea(tareaSeleccionada);
  });

  // Agregar evento para recalcular fecha fin cuando cambie fecha inicio
  document.getElementById('fechaInicio').addEventListener('change', function() {
    const tareaSeleccionada = $('#selectTarea').val(); // Usar jQuery para Select2
    if (tareaSeleccionada && tareaSeleccionada !== 'todas' && tareaSeleccionada !== '') {
      // Buscar la tarea seleccionada para obtener su periodo
      const tarea = tareas.find(t => t.id == tareaSeleccionada);
      if (tarea && tarea.periodo) {
        actualizarFechaFinSegunPeriodo(tarea.periodo);
      }
    }
  });

  // Fechas por defecto hoy
  const hoy = new Date().toISOString().slice(0, 10);
  document.getElementById('fechaInicio').value = hoy;
  document.getElementById('fechaFin').value = hoy;

  document.getElementById('btnAtras').onclick = function() {
    window.location.href = 'dashboard.php';
  };

  document.getElementById('formAsignarTarea').onsubmit = function(e) {
    e.preventDefault();
    const empleado_id = $('#selectEmpleado').val(); // Usar jQuery para Select2
    const tarea_id = $('#selectTarea').val(); // Usar jQuery para Select2
    const fecha_inicio = document.getElementById('fechaInicio').value;
    
    if (!empleado_id || !tarea_id || !fecha_inicio) {
      alert('Por favor complete todos los campos requeridos');
      return;
    }
    
    // Manejar diferentes combinaciones (ya no necesitamos fecha_fin ni periodo)
    if (empleado_id === 'todos' && tarea_id === 'todas') {
      // Asignar todas las tareas a todos los empleados
      asignarTodasTareasATodosEmpleados(fecha_inicio);
    } else if (empleado_id === 'todos') {
      // Asignar una tarea específica a todos los empleados
      asignarTareaATodosEmpleados(tarea_id, fecha_inicio);
    } else if (tarea_id === 'todas') {
      // Asignar todas las tareas a un empleado específico
      asignarTodasLasTareas(empleado_id, fecha_inicio);
    } else {
      // Asignar tarea individual a empleado específico
      asignarTareaIndividual(tarea_id, empleado_id, fecha_inicio);
    }
  };

  function asignarTareaIndividual(tarea_id, empleado_id, fecha_inicio) {
    fetch('../back/asignar-tarea', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ tarea_id, empleado_id, fecha_inicio })
    })
    .then(r => r.json())
    .then(resp => {
      if (resp.success) {
        alert('Tarea asignada correctamente.');
        resetearFormulario();
      } else {
        alert('Error al asignar tarea: ' + (resp.error || 'Error desconocido'));
      }
    })
    .catch(error => {
      console.error('Error:', error);
      alert('Error de conexión al asignar tarea');
    });
  }

  function asignarTodasLasTareas(empleado_id, fecha_inicio) {
    if (!confirm(`¿Está seguro de asignar TODAS las tareas (${tareas.length} tareas) al empleado seleccionado?\n\nSe omitirán las tareas que ya estén asignadas.`)) {
      return;
    }

    const asignaciones = [];
    
    // Preparar todas las asignaciones (solo necesitamos tarea_id, empleado_id y fecha_inicio)
    tareas.forEach(tarea => {
      asignaciones.push({
        tarea_id: tarea.id,
        empleado_id: empleado_id,
        fecha_inicio: fecha_inicio
      });
    });

    // Enviar todas las asignaciones
    fetch('../back/asignar-todas-tareas', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ asignaciones })
    })
    .then(r => r.json())
    .then(resp => {
      if (resp.success) {
        let mensaje = `Se asignaron correctamente ${resp.asignadas} nuevas tareas de ${resp.total}.`;
        if (resp.duplicadas > 0) {
          mensaje += `\nSe omitieron ${resp.duplicadas} tareas que ya estaban asignadas.`;
        }
        alert(mensaje);
        resetearFormulario();
      } else {
        alert('Error al asignar tareas: ' + (resp.error || 'Error desconocido'));
      }
    })
    .catch(error => {
      console.error('Error:', error);
      alert('Error de conexión al asignar tareas');
    });
  }

  function asignarTareaATodosEmpleados(tarea_id, fecha_inicio) {
    const cantidadEmpleados = empleados.length;
    if (!confirm(`¿Está seguro de asignar esta tarea a TODOS los empleados (${cantidadEmpleados} empleados)?\n\nSe omitirán los empleados que ya tengan esta tarea asignada.`)) {
      return;
    }

    fetch('../back/asignar-todos-empleados', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ 
        tarea_id: tarea_id,
        fecha_inicio: fecha_inicio,
        todas_las_tareas: false
      })
    })
    .then(r => r.json())
    .then(resp => {
      if (resp.success) {
        let mensaje = `Se asignó la tarea a ${resp.asignaciones_exitosas} de ${resp.empleados} empleados.`;
        if (resp.asignaciones_duplicadas > 0) {
          mensaje += `\nSe omitieron ${resp.asignaciones_duplicadas} empleados que ya tenían esta tarea asignada.`;
        }
        alert(mensaje);
        resetearFormulario();
      } else {
        alert('Error al asignar tarea: ' + (resp.error || 'Error desconocido'));
      }
    })
    .catch(error => {
      console.error('Error:', error);
      alert('Error de conexión al asignar tarea');
    });
  }

  function asignarTodasTareasATodosEmpleados(fecha_inicio) {
    const cantidadEmpleados = empleados.length;
    const cantidadTareas = tareas.length;
    const totalAsignaciones = cantidadEmpleados * cantidadTareas;
    
    if (!confirm(`¿Está seguro de asignar TODAS las tareas (${cantidadTareas}) a TODOS los empleados (${cantidadEmpleados})?\n\nEsto generaría un máximo de ${totalAsignaciones} asignaciones.\nSe omitirán las asignaciones que ya existan.`)) {
      return;
    }

    fetch('../back/asignar-todos-empleados', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ 
        fecha_inicio: fecha_inicio,
        todas_las_tareas: true
      })
    })
    .then(r => r.json())
    .then(resp => {
      if (resp.success) {
        let mensaje = `Se realizaron ${resp.asignaciones_exitosas} asignaciones exitosas a ${resp.empleados} empleados.`;
        if (resp.asignaciones_duplicadas > 0) {
          mensaje += `\nSe omitieron ${resp.asignaciones_duplicadas} asignaciones que ya existían.`;
        }
        alert(mensaje);
        resetearFormulario();
      } else {
        alert('Error al asignar tareas: ' + (resp.error || 'Error desconocido'));
      }
    })
    .catch(error => {
      console.error('Error:', error);
      alert('Error de conexión al asignar tareas');
    });
  }

  function resetearFormulario() {
    document.getElementById('formAsignarTarea').reset();
    document.getElementById('previewTarea').style.display = 'none';
    document.getElementById('fechaFinContainer').style.display = 'none'; // Siempre oculto
    // Volver a poner fechas por defecto
    const hoy = new Date().toISOString().slice(0, 10);
    document.getElementById('fechaInicio').value = hoy;
    // Resetear Select2
    $('#selectEmpleado').val('').trigger('change');
    $('#selectTarea').val('').trigger('change');
  }

  // Función auxiliar para calcular fecha fin basada en periodo
  function calcularFechaFin(fechaInicio, periodo) {
    const fecha = new Date(fechaInicio);
    fecha.setDate(fecha.getDate() + parseInt(periodo) - 1);
    return fecha.toISOString().slice(0, 10);
  }

  // Función para formatear fecha para mostrar
  function formatearFecha(fecha) {
    const fechaObj = new Date(fecha);
    return fechaObj.toLocaleDateString('es-ES', {
      year: 'numeric',
      month: 'long',
      day: 'numeric'
    });
  }

  // Función para manejar errores de validación
  function manejarErrorValidacion(xhr) {
    try {
      const response = JSON.parse(xhr.responseText);
      if (response.error && Array.isArray(response.duplicados) && response.duplicados.length > 0) {
        // Mostrar información específica sobre duplicados
        let mensaje = response.error + "\n\nAsignaciones duplicadas encontradas:\n";
        response.duplicados.forEach(dup => {
          mensaje += `• ${dup.tarea} → ${dup.empleado}\n`;
        });
        
        alert(mensaje); // Usando alert por simplicidad, podrías usar un sistema de notificaciones más sofisticado
      } else if (response.error) {
        alert(response.error);
      } else {
        alert('Error en la validación de datos');
      }
    } catch (e) {
      alert('Error al procesar la respuesta del servidor');
    }
  }
});
