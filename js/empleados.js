
let tareasEmpleado = [];
let tareaObsActual = null;
let tareaDetalleActual = null;

document.addEventListener('DOMContentLoaded', function() {
    fetchInfoEmpleado();
    cargarTareas().then(() => {
        mostrarTareas('Administrativa');
    }).catch(error => {
        console.error('Error al cargar tareas iniciales:', error);
    });
    document.querySelectorAll('#tabsGestion .nav-link').forEach(tab => {
        tab.addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelectorAll('#tabsGestion .nav-link').forEach(t => t.classList.remove('active'));
            this.classList.add('active');
            mostrarTareas(this.textContent.trim());
        });
    });
    
    // Agregar evento al botón de finalizar tarea
    const btnConfirmarFinalizar = document.getElementById('btnConfirmarFinalizar');
    if (btnConfirmarFinalizar) {
        btnConfirmarFinalizar.addEventListener('click', finalizarTarea);
    }
    
    // Validar archivo al seleccionar
    const inputArchivo = document.getElementById('archivoSoporte');
    if (inputArchivo) {
        inputArchivo.addEventListener('change', function(e) {
            const archivo = e.target.files[0];
            if (archivo) {
                // Validar tamaño (5MB máximo)
                if (archivo.size > 5 * 1024 * 1024) {
                    alert('El archivo no puede superar los 5MB');
                    e.target.value = '';
                    return;
                }

                // Validar tipo
                const tiposPermitidos = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
                if (!tiposPermitidos.includes(archivo.type)) {
                    alert('Solo se permiten archivos PDF o imágenes (JPG, PNG)');
                    e.target.value = '';
                    return;
                }
                
                console.log('Archivo válido seleccionado:', archivo.name);
            }
        });
    }
    
    // Agregar funcionalidad de trazabilidad al textarea de observaciones finales
    document.addEventListener('shown.bs.modal', function(e) {
        if (e.target.id === 'modalFinalizarTarea') {
            const textarea = document.getElementById('observacionesFinal');
            if (textarea && !textarea.hasAttribute('data-trazabilidad-setup')) {
                textarea.setAttribute('data-trazabilidad-setup', 'true');
                textarea.addEventListener('keydown', function(event) {
                    if (event.key === 'Enter' && !event.shiftKey) {
                        event.preventDefault();
                        agregarFechaActualFinalizar(textarea);
                    }
                });
            }
        }
    });
});

function agregarFechaActualFinalizar(textarea) {
    const hoy = new Date();
    const fechaFormateada = hoy.toLocaleDateString('es-CO', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
    });
    
    const valorActual = textarea.value;
    const nuevaLinea = valorActual ? '\n' : '';
    const textoFecha = `${nuevaLinea}[${fechaFormateada}] `;
    
    // Insertar la fecha en la posición del cursor
    const cursorPos = textarea.selectionStart;
    const antes = valorActual.substring(0, cursorPos);
    const despues = valorActual.substring(cursorPos);
    
    textarea.value = antes + textoFecha + despues;
    
    // Posicionar el cursor después de la fecha
    const nuevaPosicion = cursorPos + textoFecha.length;
    textarea.setSelectionRange(nuevaPosicion, nuevaPosicion);
    textarea.focus();
}

function fetchInfoEmpleado() {
    console.log('Intentando obtener info del empleado...');
    fetch('../back/empleado/info')
        .then(r => {
            console.log('Respuesta del servidor:', r.status);
            return r.json();
        })
        .then(data => {
            console.log('Datos recibidos:', data);
            if (data.success) {
                // Cambia el texto de bienvenida
                document.getElementById('nombreUsuario').textContent = data.nombre;
            } else {
                console.error('Error en fetchInfoEmpleado:', data.error);
            }
        })
        .catch(error => {
            console.error('Error en fetch:', error);
        });
}

function cargarTareas() {
    console.log('Intentando cargar tareas...');
    return fetch('../back/empleado/tareas')
        .then(r => {
            console.log('Respuesta del servidor para tareas:', r.status);
            return r.json();
        })
        .then(data => {
            console.log('Datos de tareas recibidos:', data);
            if (data.success) {
                tareasEmpleado = data.tareas;
                console.log('Tareas cargadas:', tareasEmpleado.length);
                
                // Mostrar detalles de cada tarea para depuración
                tareasEmpleado.forEach((tarea, index) => {
                    console.log(`Tarea ${index + 1}:`, {
                        id: tarea.id,
                        tarea_id: tarea.tarea_id,
                        contenido: tarea.contenido || tarea.nombre,
                        estado: tarea.estado,
                        gestion: tarea.gestion || tarea.tipo_gestion,
                        periodo: tarea.periodo,
                        fecha_inicio: tarea.fecha_inicio,
                        observaciones_finales: tarea.observaciones_finales // Debug para ver si llegan las obs finales
                    });
                });
                
                return data.tareas; // Retornar las tareas para encadenar promesas
            } else {
                console.error('Error en cargarTareas:', data.error);
                alert('Error al cargar tareas: ' + (data.error || 'Error desconocido'));
                throw new Error('Error al cargar tareas');
            }
        })
        .catch(error => {
            console.error('Error en fetch de tareas:', error);
            alert('Error de conexión al cargar tareas');
            throw error;
        });
}

// --- helpers para tiempo y color de fila ---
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

function getFilaClass(segundos, estado) {
  // Si la tarea está finalizada, siempre verde
  if (estado === 'Finalizada') return 'fila-verde';
  
  // Mejorar los rangos para períodos largos
  const unHora = 3600;
  const unDia = 24 * unHora;
  const unaSemana = 7 * unDia;
  
  if (segundos < 2 * unHora) return 'fila-roja'; // < 2 horas
  if (segundos < unDia) return 'fila-amarilla'; // < 1 día
  if (segundos < unaSemana) return 'fila-verde'; // < 1 semana
  return 'fila-verde'; // >= 1 semana
}

// Función para calcular tiempo restante inteligente basado en periodo
function calcularTiempoRestanteInteligente(tarea) {
  // Si la tarea está finalizada, no mostrar contador
  if (tarea.estado === 'Finalizada') return -1; // -1 indica tarea finalizada
  
  if (!tarea.fecha_inicio || !tarea.periodo) return 0;
  
  // Crear fecha para Colombia (UTC-5)
  const ahora = new Date();
  const colombiaOffset = -5 * 60; // Colombia UTC-5 en minutos
  const utc = ahora.getTime() + (ahora.getTimezoneOffset() * 60000);
  const ahoraColombia = new Date(utc + (colombiaOffset * 60000));
  
  const fechaInicio = new Date(tarea.fecha_inicio + 'T00:00:00');
  const periodo = tarea.periodo.toLowerCase();
  
  switch(periodo) {
    case 'diario':
      // Para tareas diarias: siempre calcular desde HOY hasta medianoche del día siguiente
      // No importa cuándo se asignó la tarea, las diarias se resetean cada día
      const hoyInicio = new Date(ahoraColombia);
      hoyInicio.setHours(0, 0, 0, 0); // Medianoche de hoy
      
      const mananaColombia = new Date(ahoraColombia);
      mananaColombia.setDate(mananaColombia.getDate() + 1); // Mañana
      mananaColombia.setHours(0, 0, 0, 0); // 00:00:00 (medianoche de mañana)
      
      const tiempoRestante = Math.max(0, Math.floor((mananaColombia.getTime() - ahoraColombia.getTime()) / 1000));
      // Limitar a máximo 24 horas (86400 segundos) para tareas diarias
      return Math.min(tiempoRestante, 86400);
      
    case 'semanal':
      const fechaFinSemanal = new Date(fechaInicio);
      fechaFinSemanal.setDate(fechaFinSemanal.getDate() + 7);
      fechaFinSemanal.setHours(0, 0, 0, 0); // Medianoche
      return Math.max(0, Math.floor((fechaFinSemanal.getTime() - ahoraColombia.getTime()) / 1000));
      
    case 'quincenal':
      const fechaFinQuincenal = new Date(fechaInicio);
      fechaFinQuincenal.setDate(fechaFinQuincenal.getDate() + 15);
      fechaFinQuincenal.setHours(0, 0, 0, 0); // Medianoche
      return Math.max(0, Math.floor((fechaFinQuincenal.getTime() - ahoraColombia.getTime()) / 1000));
      
    case 'mensual':
      const fechaFinMensual = new Date(fechaInicio);
      fechaFinMensual.setMonth(fechaFinMensual.getMonth() + 1);
      fechaFinMensual.setHours(0, 0, 0, 0); // Medianoche
      return Math.max(0, Math.floor((fechaFinMensual.getTime() - ahoraColombia.getTime()) / 1000));
      
    case 'bimestral':
      const fechaFinBimestral = new Date(fechaInicio);
      fechaFinBimestral.setMonth(fechaFinBimestral.getMonth() + 2);
      fechaFinBimestral.setHours(0, 0, 0, 0); // Medianoche
      return Math.max(0, Math.floor((fechaFinBimestral.getTime() - ahoraColombia.getTime()) / 1000));
      
    case 'trimestral':
      const fechaFinTrimestral = new Date(fechaInicio);
      fechaFinTrimestral.setMonth(fechaFinTrimestral.getMonth() + 3);
      fechaFinTrimestral.setHours(0, 0, 0, 0); // Medianoche
      return Math.max(0, Math.floor((fechaFinTrimestral.getTime() - ahoraColombia.getTime()) / 1000));
      
    case 'cuatrimestral':
      const fechaFinCuatrimestral = new Date(fechaInicio);
      fechaFinCuatrimestral.setMonth(fechaFinCuatrimestral.getMonth() + 4);
      fechaFinCuatrimestral.setHours(0, 0, 0, 0); // Medianoche
      return Math.max(0, Math.floor((fechaFinCuatrimestral.getTime() - ahoraColombia.getTime()) / 1000));
      
    case 'semestral':
      const fechaFinSemestral = new Date(fechaInicio);
      fechaFinSemestral.setMonth(fechaFinSemestral.getMonth() + 6);
      fechaFinSemestral.setHours(0, 0, 0, 0); // Medianoche
      return Math.max(0, Math.floor((fechaFinSemestral.getTime() - ahoraColombia.getTime()) / 1000));
      
    case 'anual':
      const fechaFinAnual = new Date(fechaInicio);
      fechaFinAnual.setFullYear(fechaFinAnual.getFullYear() + 1);
      fechaFinAnual.setHours(0, 0, 0, 0); // Medianoche
      return Math.max(0, Math.floor((fechaFinAnual.getTime() - ahoraColombia.getTime()) / 1000));
      
    default:
      // Fallback: usar el número como días desde fecha inicio
      const diasPeriodo = parseInt(tarea.periodo) || 1;
      const fin = new Date(fechaInicio.getTime() + 86400000 * diasPeriodo);
      fin.setHours(0, 0, 0, 0); // Medianoche
      return Math.max(0, Math.floor((fin.getTime() - ahoraColombia.getTime()) / 1000));
  }
}

function inicializarDataTable(tablaId) {
  if ($.fn.DataTable.isDataTable(`#${tablaId}`)) {
    $(`#${tablaId}`).DataTable().destroy();
  }
  
  $(`#${tablaId}`).DataTable({
    responsive: true,
    language: {
      processing: "Procesando...",
      search: "Buscar:",
      lengthMenu: "Mostrar _MENU_ tareas",
      info: "Mostrando tareas del _START_ al _END_ de un total de _TOTAL_ tareas",
      infoEmpty: "Mostrando tareas del 0 al 0 de un total de 0 tareas",
      infoFiltered: "(filtrado de un total de _MAX_ tareas)",
      loadingRecords: "Cargando...",
      zeroRecords: "No se encontraron tareas",
      emptyTable: "No hay tareas disponibles",
      paginate: {
        first: "Primero",
        previous: "Anterior", 
        next: "Siguiente",
        last: "Último"
      }
    },
    pageLength: 15,
    lengthMenu: [[10, 15, 25, -1], [10, 15, 25, "Todas"]],
    order: [[2, 'desc'], [3, 'asc']], // Ordenar por estado (desc para que "Iniciada" aparezca primero) y luego por tiempo restante
    columnDefs: [
      {
        targets: [4], // Columna de acciones
        orderable: false,
        searchable: false
      },
      {
        targets: [2], // Columna de estado - orden personalizado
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
        targets: [3], // Columna de tiempo restante
        type: 'string'
      }
    ],
    autoWidth: false
  });
}

let intervalTiempos = null;

function normalizaGestion(str) {
    if (!str) return '';
    return str.toLowerCase().replace(/á/g,'a').replace(/é/g,'e').replace(/í/g,'i').replace(/ó/g,'o').replace(/ú/g,'u').replace(/[^a-z0-9]/g,'');
}

function mostrarTareas(gestion) {
    console.log('Mostrando tareas para gestión:', gestion);
    console.log('Total tareas disponibles:', tareasEmpleado.length);
    
    const tablas = {
        'Administrativa': 'tablaAdmin',
        'Operativa': 'tablaOperativa',
        'Contable': 'tablaContable',
        'Convivencia': 'tablaConvivencia',
        'SST': 'tablaSst'
    };

    // Limpiar intervalos previos
    if (intervalTiempos) clearInterval(intervalTiempos);

    // Destruir TODAS las DataTables existentes antes de proceder
    Object.values(tablas).forEach(tablaId => {
        if ($.fn.DataTable.isDataTable(`#${tablaId}`)) {
            $(`#${tablaId}`).DataTable().destroy();
        }
    });

    // Ocultar todas las tablas y mostrar solo la activa
    Object.entries(tablas).forEach(([g, id]) => {
        const tabla = document.getElementById(id);
        if (!tabla) return;
        
        if (g === gestion) {
            tabla.parentElement.parentElement.classList.add('show', 'active');
            tabla.parentElement.parentElement.style.display = '';
        } else {
            tabla.parentElement.parentElement.classList.remove('show', 'active');
            tabla.parentElement.parentElement.style.display = 'none';
        }
        
        // Limpiar completamente el tbody
        const tbody = tabla.querySelector('tbody');
        if (tbody) {
            tbody.innerHTML = '';
        }
    });

    // Filtrar tareas por gestión (normalizando)
    const gestionNorm = normalizaGestion(gestion);
    const tareas = tareasEmpleado.filter(t => {
        const g = t.gestion || t.tipo_gestion || '';
        return normalizaGestion(g) === gestionNorm;
    });
    
    console.log('Tareas filtradas para', gestion + ':', tareas.length);
    console.log('Tareas:', tareas);
    
    // Renderizar filas en la tabla correspondiente
    const tablaId = tablas[gestion];
    const tbody = document.getElementById(tablaId).querySelector('tbody');
    
    if (!tbody) {
        console.error(`No se encontró tbody para la tabla ${tablaId}`);
        return;
    }

    // Crear todas las filas de nuevo
    tareas.forEach(t => {
        // Calcular tiempo restante con lógica inteligente
        t._tiempoRestante = calcularTiempoRestanteInteligente(t);
        
        let estado = t.estado;
        let btns = `<button class='btn btn-sm btn-info me-2' onclick='verDetalleTarea(${t.tarea_id})'><i class=\"fa fa-search\"></i></button>`;
        
        if (estado === 'Asignado') {
            btns += `<button class='btn btn-sm btn-success me-2' onclick='cambiarEstadoTarea(${t.tarea_id}, \"Iniciada\")'>Iniciar tarea</button>`;
        } else if (estado === 'Iniciada') {
            btns += `<button class='btn btn-sm btn-warning me-2' onclick='abrirModalFinalizar(${t.tarea_id})'>Finalizar tarea</button>`;
        }
        
        // Mostrar botón de observaciones para todas las tareas (finalizadas en modo lectura)
        btns += `<button class='btn btn-sm btn-secondary' onclick='abrirObservaciones(${t.tarea_id})'>Observaciones</button>`;
        
        // Mostrar tiempo o estado finalizado
        const tiempoDisplay = t._tiempoRestante === -1 ? 
            '<span class="badge bg-success">Finalizada</span>' : 
            formatTiempo(t._tiempoRestante);
        
        const tr = document.createElement('tr');
        tr.className = getFilaClass(t._tiempoRestante, estado);
        tr.innerHTML = `
            <td>${t.dependencia || ''}</td>
            <td>${t.contenido || t.nombre || ''}</td>
            <td>${estado}</td>
            <td class="fw-bold tiempo-restante">${tiempoDisplay}</td>
            <td>${btns}</td>
        `;
        tbody.appendChild(tr);
        
        console.log('Tarea agregada:', {
            id: t.id,
            tarea_id: t.tarea_id,
            contenido: t.contenido || t.nombre,
            estado: estado,
            tiempoRestante: formatTiempo(t._tiempoRestante)
        });
    });
    
    // Inicializar DataTable DESPUÉS de llenar completamente la tabla
    inicializarDataTable(tablaId);
    
    // Actualizar contador cada segundo solo para la tabla activa
    intervalTiempos = setInterval(() => {
        if ($.fn.DataTable.isDataTable(`#${tablaId}`)) {
            const tabla = $(`#${tablaId}`).DataTable();
            // Actualizar solo las celdas de tiempo sin reordenar toda la tabla
            tabla.rows().every(function(index) {
                const tarea = tareas[index];
                if (tarea && tarea.estado !== 'Finalizada') { // Solo actualizar tareas no finalizadas
                    // Recalcular tiempo restante
                    tarea._tiempoRestante = calcularTiempoRestanteInteligente(tarea);
                    
                    const row = this.node();
                    const celdaTiempo = row.querySelector('.tiempo-restante');
                    if (celdaTiempo) {
                        celdaTiempo.textContent = formatTiempo(tarea._tiempoRestante);
                        // Actualizar clase de fila según el tiempo
                        row.className = row.className.replace(/fila-(roja|amarilla|verde)/, '');
                        row.classList.add(getFilaClass(tarea._tiempoRestante, tarea.estado));
                    }
                }
            });
        }
    }, 1000);
}

window.verDetalleTarea = function(id) {
    fetch(`../back/empleado/tarea/${id}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const t = data.tarea;
                document.getElementById('detalleGestion').textContent = t.gestion || t.tipo_gestion || '';
                document.getElementById('detalleDependencia').textContent = t.dependencia || '';
                document.getElementById('detalleAz').textContent = t.az_libro || '';
                document.getElementById('detalleContenido').textContent = t.contenido || t.nombre || '';
                document.getElementById('detalleTipo').textContent = t.tipo || '';
                document.getElementById('detalleDescripcion').textContent = t.descripcion || '';
                document.getElementById('detallePeriodo').textContent = t.periodo || '';
                document.getElementById('detalleEstado').textContent = t.estado || '';
                document.getElementById('detalleFechaInicio').textContent = t.fecha_inicio || '';
                document.getElementById('detalleFechaFin').textContent = t.fecha_fin || '';
                
                // Mostrar archivo de soporte si existe
                const divArchivoSoporte = document.getElementById('detalleArchivoSoporte');
                const linkArchivo = document.getElementById('linkArchivoSoporte');
                if (t.urldoc && t.urldoc.trim() !== '') {
                    if (linkArchivo) linkArchivo.href = '../' + t.urldoc;
                    if (linkArchivo) linkArchivo.textContent = 'Ver archivo de soporte';
                    if (divArchivoSoporte) divArchivoSoporte.style.display = 'block';
                } else {
                    if (divArchivoSoporte) divArchivoSoporte.style.display = 'none';
                }
                
                const modal = new bootstrap.Modal(document.getElementById('modalDetalleTarea'));
                modal.show();
            } else {
                alert('No se pudo cargar el detalle');
            }
        });
}

window.cambiarEstadoTarea = function(id, nuevoEstado) {
    console.log('Cambiando estado de tarea:', id, 'a:', nuevoEstado);
    
    // Guardar la tarea que se está iniciando para mantener el foco
    const tareaIniciada = tareasEmpleado.find(t => t.tarea_id == id);
    const tareaParaResaltar = tareaIniciada ? {
        id: id,
        contenido: tareaIniciada.contenido || tareaIniciada.nombre,
        nuevoEstado: nuevoEstado
    } : null;
    
    fetch(`../back/empleado/tarea/${id}/estado`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ estado: nuevoEstado })
    })
    .then(r => {
        console.log('Respuesta cambio estado:', r.status);
        return r.json();
    })
    .then(data => {
        console.log('Resultado cambio estado:', data);
        if (data.success) {
            // Mensaje más específico
            const mensaje = nuevoEstado === 'Iniciada' ? 
                'Tarea iniciada correctamente. Ahora aparece al inicio de la lista.' : 
                `Estado de tarea actualizado a "${nuevoEstado}" correctamente`;
            
            // Mostrar notificación visual en lugar de alert
            if (nuevoEstado === 'Iniciada') {
                mostrarNotificacion('✅ Tarea iniciada correctamente', 'success');
            } else {
                alert(mensaje);
            }
            
            // Pequeño delay para asegurar que la BD se actualice
            setTimeout(() => {
                // Recargar todas las tareas desde el servidor
                cargarTareas().then(() => {
                    // Obtener la gestión activa para refrescar solo esa tabla
                    const tabActivo = document.querySelector('#tabsGestion .nav-link.active');
                    const gestionActiva = tabActivo ? tabActivo.textContent.trim() : 'Administrativa';
                    
                    // Refrescar la tabla con datos actualizados
                    mostrarTareas(gestionActiva);
                    
                    // Si se inició una tarea, resaltarla temporalmente
                    if (tareaParaResaltar && nuevoEstado === 'Iniciada') {
                        setTimeout(() => {
                            resaltarTareaIniciada(tareaParaResaltar.id);
                        }, 500);
                    }
                });
            }, 300); // 300ms de delay
        } else {
            alert('No se pudo cambiar el estado: ' + (data.error || 'Error desconocido'));
        }
    })
    .catch(error => {
        console.error('Error al cambiar estado:', error);
        alert('Error de conexión al cambiar estado');
    });
}

// Función para resaltar visualmente una tarea recién iniciada
function resaltarTareaIniciada(tareaId) {
    // Buscar la fila de la tarea en todas las tablas activas
    const tablas = ['tablaAdmin', 'tablaOperativa', 'tablaContable', 'tablaConvivencia', 'tablaSst'];
    
    tablas.forEach(tablaId => {
        const tabla = document.getElementById(tablaId);
        if (tabla && tabla.closest('.tab-pane').classList.contains('active')) {
            // Buscar la fila que contenga un botón con el ID de la tarea
            const filas = tabla.querySelectorAll('tbody tr');
            filas.forEach(fila => {
                const botones = fila.querySelectorAll('button[onclick*="' + tareaId + '"]');
                if (botones.length > 0) {
                    // Agregar clase de resaltado
                    fila.classList.add('tarea-iniciada-highlight');
                    
                    // Scroll hacia la fila si es necesario
                    fila.scrollIntoView({ 
                        behavior: 'smooth', 
                        block: 'center',
                        inline: 'nearest'
                    });
                    
                    // Quitar el resaltado después de 4 segundos
                    setTimeout(() => {
                        fila.classList.remove('tarea-iniciada-highlight');
                    }, 4000);
                    
                    console.log('Tarea resaltada:', tareaId);
                }
            });
        }
    });
}

// Función para mostrar notificaciones visuales
function mostrarNotificacion(mensaje, tipo = 'info') {
    // Crear contenedor de notificaciones si no existe
    let contenedor = document.getElementById('notificaciones-container');
    if (!contenedor) {
        contenedor = document.createElement('div');
        contenedor.id = 'notificaciones-container';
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
    if (!document.getElementById('notificacion-styles')) {
        const style = document.createElement('style');
        style.id = 'notificacion-styles';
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

window.abrirModalFinalizar = function(tareaId) {
    const tarea = tareasEmpleado.find(t => t.tarea_id == tareaId);
    if (!tarea) return;
    
    // Configurar el modal
    document.getElementById('modalFinalizarTareaLabel').textContent = 'Finalizar: ' + (tarea.contenido || tarea.nombre || '');
    document.getElementById('tareaIdFinalizar').value = tareaId;
    
    // Limpiar formulario
    document.getElementById('observacionesFinal').value = '';
    const inputArchivo = document.getElementById('archivoSoporte');
    if (inputArchivo) {
        inputArchivo.value = '';
    }
    
    const modal = new bootstrap.Modal(document.getElementById('modalFinalizarTarea'));
    modal.show();
}

window.finalizarTarea = function() {
    const elementoTareaId = document.getElementById('tareaIdFinalizar');
    const elementoObservaciones = document.getElementById('observacionesFinal');
    const elementoArchivo = document.getElementById('archivoSoporte');
    const btnFinalizar = document.getElementById('btnConfirmarFinalizar');
    
    console.log('Elementos encontrados:');
    console.log('tareaIdFinalizar:', elementoTareaId);
    console.log('observacionesFinal:', elementoObservaciones);
    console.log('archivoSoporte:', elementoArchivo);
    
    if (!elementoTareaId) {
        alert('Error: No se encontró el campo ID de tarea. Recarga la página.');
        return;
    }
    
    if (!elementoObservaciones) {
        alert('Error: No se encontró el campo de observaciones. Recarga la página.');
        return;
    }
    
    const tareaId = elementoTareaId.value;
    const observaciones = elementoObservaciones.value;
    
    console.log('Valores capturados:');
    console.log('tareaId:', tareaId);
    console.log('observaciones:', observaciones);
    
    if (!tareaId) {
        alert('Error: ID de tarea no válido.');
        return;
    }
    
    // Crear FormData para manejar archivos
    const formData = new FormData();
    formData.append('observaciones_finales', observaciones);
    
    // Agregar archivo si se seleccionó
    if (elementoArchivo && elementoArchivo.files[0]) {
        formData.append('soporte', elementoArchivo.files[0]);
        console.log('Archivo seleccionado:', elementoArchivo.files[0].name);
    }
    
    // Mostrar loading en el botón
    if (btnFinalizar) {
        btnFinalizar.disabled = true;
        btnFinalizar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Finalizando...';
    }
    
    console.log('Finalizando tarea:', tareaId, 'con observaciones:', observaciones);
    
    fetch(`../back/empleado/tarea/${tareaId}/finalizar`, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin'
    })
    .then(r => r.json())
    .then(data => {
        console.log('Respuesta del servidor al finalizar tarea:', data);
        if (data.success) {
            // Cerrar modal
            bootstrap.Modal.getInstance(document.getElementById('modalFinalizarTarea')).hide();
            
            // Mostrar mensaje con información del archivo si se subió
            const mensaje = data.archivo_subido ? 
                'Tarea finalizada exitosamente con archivo de soporte' : 
                'Tarea finalizada exitosamente';
            alert(mensaje);
            
            // Pequeño delay para asegurar que la BD se actualice
            setTimeout(() => {
                // Recargar todas las tareas desde el servidor para asegurar datos actualizados
                cargarTareas().then(() => {
                    // Obtener la gestión activa para mostrar la tabla correcta
                    const tabActivo = document.querySelector('#tabsGestion .nav-link.active');
                    const gestionActiva = tabActivo ? tabActivo.textContent.trim() : 'Administrativa';
                    
                    // Mostrar las tareas actualizadas
                    mostrarTareas(gestionActiva);
                });
            }, 300); // 300ms de delay
        } else {
            alert('No se pudo finalizar la tarea: ' + (data.message || data.error || 'Error desconocido'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al finalizar la tarea');
    })
    .finally(() => {
        // Restaurar botón
        if (btnFinalizar) {
            btnFinalizar.disabled = false;
            btnFinalizar.innerHTML = '<i class="fas fa-check"></i> Finalizar Tarea';
        }
    });
}

window.abrirObservaciones = function(id) {
    tareaObsActual = id;
    const tarea = tareasEmpleado.find(t => t.tarea_id == id);
    if (!tarea) return;
    
    const esFinalizada = tarea.estado === 'Finalizada';
    const tituloModal = esFinalizada ? 'Observaciones de la tarea (Solo lectura)' : 'Observaciones de la tarea';
    
    if (!document.getElementById('modalObservaciones')) {
        // Crear modal si no existe
        const modalHtml = `<div class=\"modal fade\" id=\"modalObservaciones\" tabindex=\"-1\" aria-labelledby=\"obsLabel\" aria-hidden=\"true\">
          <div class=\"modal-dialog modal-lg\">
            <div class=\"modal-content\">
              <div class=\"modal-header\">
                <h5 class=\"modal-title\" id=\"obsLabel\">Observaciones de la tarea</h5>
                <button type=\"button\" class=\"btn-close\" data-bs-dismiss=\"modal\" aria-label=\"Cerrar\"></button>
              </div>
              <div class=\"modal-body\">
                <div class=\"alert alert-info\" id=\"alertTrazabilidad\">
                  <i class=\"fas fa-info-circle\"></i>
                  <strong>Trazabilidad:</strong> Presiona Enter para agregar automáticamente la fecha actual y crear un nuevo renglón.
                </div>
                <div class=\"alert alert-warning\" id=\"alertSoloLectura\" style=\"display: none;\">
                  <i class=\"fas fa-eye\"></i>
                  <strong>Solo lectura:</strong> Esta tarea está finalizada. No se pueden editar las observaciones.
                </div>
                
                <div class=\"mb-3\">
                  <label for=\"campoObservaciones\" class=\"form-label\">Observaciones durante el proceso:</label>
                  <textarea id=\"campoObservaciones\" class=\"form-control\" rows=\"6\" placeholder=\"Escribe tus observaciones aquí. Presiona Enter para agregar la fecha actual...\"></textarea>
                </div>
                
                <div class=\"mb-3\" id=\"containerObsFinales\" style=\"display: none;\">
                  <label for=\"campoObservacionesFinales\" class=\"form-label\">Observaciones finales:</label>
                  <textarea id=\"campoObservacionesFinales\" class=\"form-control\" rows=\"4\" readonly></textarea>
                </div>
              </div>
              <div class=\"modal-footer\">
                <button type=\"button\" class=\"btn btn-secondary\" data-bs-dismiss=\"modal\">Cerrar</button>
                <button type=\"button\" class=\"btn btn-primary\" id=\"guardarObsBtn\">Guardar</button>
              </div>
            </div>
          </div>
        </div>`;
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        document.getElementById('guardarObsBtn').addEventListener('click', guardarObservaciones);
        
        // Agregar evento de Enter para trazabilidad
        document.getElementById('campoObservaciones').addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                agregarFechaActual();
            }
        });
    }
    
    // Actualizar título del modal
    document.getElementById('obsLabel').textContent = tituloModal;
    
    // Configurar campos según el estado de la tarea
    const campoObs = document.getElementById('campoObservaciones');
    const campoObsFinales = document.getElementById('campoObservacionesFinales');
    const containerObsFinales = document.getElementById('containerObsFinales');
    const alertTrazabilidad = document.getElementById('alertTrazabilidad');
    const alertSoloLectura = document.getElementById('alertSoloLectura');
    const btnGuardar = document.getElementById('guardarObsBtn');
    
    if (esFinalizada) {
        // Modo solo lectura para tareas finalizadas
        campoObs.readOnly = true;
        campoObs.value = tarea.observaciones || 'Sin observaciones durante el proceso';
        
        // Mostrar observaciones finales si existen
        if (tarea.observaciones_finales) {
            containerObsFinales.style.display = 'block';
            campoObsFinales.value = tarea.observaciones_finales;
        } else {
            containerObsFinales.style.display = 'block';
            campoObsFinales.value = 'Sin observaciones finales registradas';
        }
        
        // Mostrar alerta de solo lectura y ocultar trazabilidad
        alertTrazabilidad.style.display = 'none';
        alertSoloLectura.style.display = 'block';
        btnGuardar.style.display = 'none';
    } else {
        // Modo editable para tareas activas
        campoObs.readOnly = false;
        campoObs.value = tarea.observaciones || '';
        containerObsFinales.style.display = 'none';
        
        // Mostrar alerta de trazabilidad y ocultar solo lectura
        alertTrazabilidad.style.display = 'block';
        alertSoloLectura.style.display = 'none';
        btnGuardar.style.display = 'inline-block';
    }
    
    const modal = new bootstrap.Modal(document.getElementById('modalObservaciones'));
    modal.show();
}

function agregarFechaActual() {
    const textarea = document.getElementById('campoObservaciones');
    const hoy = new Date();
    const fechaFormateada = hoy.toLocaleDateString('es-CO', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
    });
    
    const valorActual = textarea.value;
    const nuevaLinea = valorActual ? '\n' : '';
    const textoFecha = `${nuevaLinea}[${fechaFormateada}] `;
    
    // Insertar la fecha en la posición del cursor
    const cursorPos = textarea.selectionStart;
    const antes = valorActual.substring(0, cursorPos);
    const despues = valorActual.substring(cursorPos);
    
    textarea.value = antes + textoFecha + despues;
    
    // Posicionar el cursor después de la fecha
    const nuevaPosicion = cursorPos + textoFecha.length;
    textarea.setSelectionRange(nuevaPosicion, nuevaPosicion);
    textarea.focus();
}

function guardarObservaciones() {
    const obs = document.getElementById('campoObservaciones').value;
    fetch(`../back/empleado/tarea/${tareaObsActual}/observaciones`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ observaciones: obs })
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            // Cerrar modal
            bootstrap.Modal.getInstance(document.getElementById('modalObservaciones')).hide();
            
            alert('Observaciones guardadas correctamente');
            
            // Pequeño delay para asegurar que la BD se actualice
            setTimeout(() => {
                // Recargar todas las tareas desde el servidor
                cargarTareas().then(() => {
                    // Obtener la gestión activa para refrescar solo esa tabla
                    const tabActivo = document.querySelector('#tabsGestion .nav-link.active');
                    const gestionActiva = tabActivo ? tabActivo.textContent.trim() : 'Administrativa';
                    
                    // Refrescar la tabla con datos actualizados
                    mostrarTareas(gestionActiva);
                });
            }, 300); // 300ms de delay
        } else {
            alert('No se pudo guardar la observación');
        }
    })
    .catch(error => {
        console.error('Error al guardar observaciones:', error);
        alert('Error de conexión al guardar observaciones');
    });
}