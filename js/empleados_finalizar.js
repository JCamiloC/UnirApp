/**
 * Funcionalidad completa para el portal de empleados
 * Incluye carga de tareas, gestión de estados y finalización con soporte
 */

// Variables globales para el modal de finalizar
let tareaFinalizarActual = null;

// Variables globales para las tablas
let tablaTodasTareas = null;
let tablaEnProceso = null;
let tablaFinalizadas = null;

/**
 * Cargar información del empleado
 */
function fetchInfoEmpleado() {
    fetch('../back/empleado/info')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const emp = data.empleado;
                document.getElementById('nombreEmpleado').textContent = emp.nombre || 'N/A';
                document.getElementById('sedeEmpleado').textContent = emp.sede || 'N/A';
                document.getElementById('correoEmpleado').textContent = emp.correo || 'N/A';
                document.getElementById('fechaIngreso').textContent = emp.fecha_ingreso || 'N/A';
            } else {
                console.error('Error al obtener información del empleado:', data.error);
            }
        })
        .catch(error => {
            console.error('Error en fetch de empleado:', error);
        });
}

/**
 * Cargar tareas del empleado
 */
function cargarTareas() {
    fetch('../back/empleado/tareas')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                console.log('Tareas cargadas:', data.tareas);
                mostrarTareas('todas');
                
                // Almacenar tareas globalmente para filtros
                window.tareasEmpleado = data.tareas;
            } else {
                console.error('Error al cargar tareas:', data.error);
                alert('Error al cargar las tareas: ' + (data.error || 'Error desconocido'));
            }
        })
        .catch(error => {
            console.error('Error en fetch de tareas:', error);
            alert('Error de conexión al cargar las tareas');
        });
}

/**
 * Formatear tiempo en segundos a formato inteligente (meses, días, horas)
 */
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

/**
 * Obtener clase CSS según el tiempo restante
 */
function getFilaClass(segundos) {
    const unHora = 3600;
    const unDia = 24 * unHora;
    
    if (segundos <= 0) return 'table-danger';
    if (segundos <= 2 * unHora) return 'table-warning'; // < 2 horas
    if (segundos <= unDia) return 'table-info'; // < 1 día
    return ''; // >= 1 día
}

/**
 * Calcular tiempo restante inteligente con zona horaria de Colombia
 */
function calcularTiempoRestanteInteligente(tarea) {
    const ahora = new Date();
    
    // Ajustar la hora actual a Colombia (UTC-5)
    const colombiaOffset = -5 * 60; // Colombia es UTC-5
    const utc = ahora.getTime() + (ahora.getTimezoneOffset() * 60000);
    const ahoraColombia = new Date(utc + (colombiaOffset * 60000));

    let fechaLimite = null;
    let tiempoRestanteSegundos = 0;
    let estaVencida = false;

    // Si la tarea está finalizada, usar la fecha de finalización real
    if (tarea.estado === 'finalizada' && tarea.fecha_finalizacion) {
        fechaLimite = new Date(tarea.fecha_finalizacion);
        const tiempoUsado = Math.floor((fechaLimite.getTime() - new Date(tarea.fecha_inicio).getTime()) / 1000);
        const tiempoAsignado = parseInt(tarea.tiempo_estimado) * 3600;
        tiempoRestanteSegundos = tiempoAsignado - tiempoUsado;
        
        return {
            texto: tiempoRestanteSegundos >= 0 ? 
                `Finalizada (+${formatTiempo(tiempoRestanteSegundos)})` :
                `Finalizada (${formatTiempo(Math.abs(tiempoRestanteSegundos))} excedido)`,
            segundos: tiempoRestanteSegundos,
            estaVencida: tiempoRestanteSegundos < 0,
            fechaLimite: fechaLimite
        };
    }

    // Para tareas activas, calcular basado en tiempo estimado y fecha de inicio
    if (tarea.fecha_inicio) {
        const fechaInicio = new Date(tarea.fecha_inicio);
        const tiempoEstimadoHoras = parseInt(tarea.tiempo_estimado) || 1;
        
        // Calcular fecha límite
        fechaLimite = new Date(fechaInicio.getTime() + (tiempoEstimadoHoras * 3600 * 1000));
        
        // Tiempo restante en segundos
        tiempoRestanteSegundos = Math.floor((fechaLimite.getTime() - ahoraColombia.getTime()) / 1000);
        estaVencida = tiempoRestanteSegundos <= 0;

        if (estaVencida) {
            return {
                texto: `¡VENCIDA! (${formatTiempo(Math.abs(tiempoRestanteSegundos))} excedido)`,
                segundos: tiempoRestanteSegundos,
                estaVencida: true,
                fechaLimite: fechaLimite
            };
        } else {
            return {
                texto: formatTiempo(tiempoRestanteSegundos),
                segundos: tiempoRestanteSegundos,
                estaVencida: false,
                fechaLimite: fechaLimite
            };
        }
    }

    // Si no hay fecha de inicio, usar el tiempo estimado como referencia
    const tiempoEstimadoSegundos = (parseInt(tarea.tiempo_estimado) || 1) * 3600;
    return {
        texto: formatTiempo(tiempoEstimadoSegundos),
        segundos: tiempoEstimadoSegundos,
        estaVencida: false,
        fechaLimite: null
    };
}

/**
 * Inicializar DataTable con configuración en español
 */
function inicializarDataTable(tablaId) {
    return new DataTable(`#${tablaId}`, {
        language: {
            "processing": "Procesando...",
            "lengthMenu": "Mostrar _MENU_ registros",
            "zeroRecords": "No se encontraron resultados",
            "emptyTable": "Ningún dato disponible en esta tabla",
            "info": "Mostrando registros del _START_ al _END_ de un total de _TOTAL_ registros",
            "infoEmpty": "Mostrando registros del 0 al 0 de un total de 0 registros",
            "infoFiltered": "(filtrado de un total de _MAX_ registros)",
            "search": "Buscar:",
            "loadingRecords": "Cargando...",
            "paginate": {
                "first": "Primero",
                "last": "Último",
                "next": "Siguiente",
                "previous": "Anterior"
            },
            "aria": {
                "sortAscending": ": Activar para ordenar la columna de manera ascendente",
                "sortDescending": ": Activar para ordenar la columna de manera descendente"
            }
        },
        responsive: true,
        pageLength: 10,
        lengthMenu: [[5, 10, 25, 50, -1], [5, 10, 25, 50, "Todos"]],
        order: [[0, 'desc']],
        dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
             '<"row"<"col-sm-12"tr>>' +
             '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
        columnDefs: [
            { responsivePriority: 1, targets: 0 },
            { responsivePriority: 2, targets: -1 }
        ]
    });
}

/**
 * Normalizar nombres de gestión para filtros
 */
function normalizaGestion(str) {
    return str.toLowerCase().replace(/\s+/g, '-').replace(/[áàäâ]/g, 'a').replace(/[éèëê]/g, 'e').replace(/[íìïî]/g, 'i').replace(/[óòöô]/g, 'o').replace(/[úùüû]/g, 'u');
}

/**
 * Mostrar tareas según el filtro seleccionado
 */
function mostrarTareas(gestion) {
    if (!window.tareasEmpleado) {
        console.log('No hay tareas cargadas aún');
        return;
    }

    const todasLasTareas = window.tareasEmpleado;
    
    // Filtrar tareas según la gestión seleccionada
    let tareasFiltradas = [];
    
    if (gestion === 'todas') {
        tareasFiltradas = todasLasTareas;
    } else if (gestion === 'en-proceso') {
        tareasFiltradas = todasLasTareas.filter(t => t.estado === 'en_proceso');
    } else if (gestion === 'finalizadas') {
        tareasFiltradas = todasLasTareas.filter(t => t.estado === 'finalizada');
    } else {
        // Filtrar por tipo de gestión
        tareasFiltradas = todasLasTareas.filter(t => {
            const gestionTarea = normalizaGestion(t.gestion || t.tipo_gestion || '');
            return gestionTarea.includes(gestion) || gestion.includes(gestionTarea);
        });
    }

    console.log(`Mostrando ${tareasFiltradas.length} tareas para: ${gestion}`);

    // Determinar qué tabla mostrar
    let tablaId = '';
    let tabla = null;
    
    if (gestion === 'todas') {
        tablaId = 'tablaTodasTareas';
        tabla = tablaTodasTareas;
    } else if (gestion === 'en-proceso') {
        tablaId = 'tablaEnProceso';
        tabla = tablaEnProceso;
    } else if (gestion === 'finalizadas') {
        tablaId = 'tablaFinalizadas';
        tabla = tablaFinalizadas;
    } else {
        tablaId = 'tablaTodasTareas';
        tabla = tablaTodasTareas;
    }

    // Destruir tabla existente si existe
    if (tabla) {
        tabla.destroy();
    }

    // Generar contenido HTML para la tabla
    const tbody = document.querySelector(`#${tablaId} tbody`);
    if (!tbody) {
        console.error(`No se encontró tbody para la tabla ${tablaId}`);
        return;
    }

    tbody.innerHTML = '';

    tareasFiltradas.forEach(tarea => {
        const tiempoInfo = calcularTiempoRestanteInteligente(tarea);
        const filaClass = getFilaClass(tiempoInfo.segundos);
        
        // Botones según el estado
        let botonesAccion = '';
        if (tarea.estado === 'asignada') {
            botonesAccion = `
                <button class="btn btn-sm btn-success me-1" onclick="cambiarEstadoTarea(${tarea.id}, 'en_proceso')" title="Iniciar tarea">
                    <i class="fas fa-play"></i>
                </button>`;
        } else if (tarea.estado === 'en_proceso') {
            botonesAccion = `
                <button class="btn btn-sm btn-warning me-1" onclick="abrirModalFinalizar(${tarea.id})" title="Finalizar tarea">
                    <i class="fas fa-flag-checkered"></i>
                </button>`;
        }
        
        botonesAccion += `
            <button class="btn btn-sm btn-info" onclick="verDetalleTarea(${tarea.id})" title="Ver detalle">
                <i class="fas fa-eye"></i>
            </button>`;

        const fila = `
            <tr class="${filaClass}">
                <td>${tarea.id || ''}</td>
                <td>${tarea.gestion || tarea.tipo_gestion || ''}</td>
                <td>${tarea.dependencia || ''}</td>
                <td>${tarea.az_libro || ''}</td>
                <td>${tarea.contenido || tarea.nombre || ''}</td>
                <td>${tarea.tipo || ''}</td>
                <td><span class="badge bg-${tarea.estado === 'finalizada' ? 'success' : tarea.estado === 'en_proceso' ? 'warning' : 'secondary'}">${tarea.estado}</span></td>
                <td>${tiempoInfo.texto}</td>
                <td>${botonesAccion}</td>
            </tr>
        `;
        
        tbody.innerHTML += fila;
    });

    // Reinicializar DataTable
    if (tablaId === 'tablaTodasTareas') {
        tablaTodasTareas = inicializarDataTable(tablaId);
    } else if (tablaId === 'tablaEnProceso') {
        tablaEnProceso = inicializarDataTable(tablaId);
    } else if (tablaId === 'tablaFinalizadas') {
        tablaFinalizadas = inicializarDataTable(tablaId);
    }

    // Actualizar contadores en tiempo real cada minuto
    if (tabla) {
        setInterval(() => {
            tabla.rows().every(function(index) {
                const data = this.data();
                const tareaId = data[0];
                const tareaActual = tareasFiltradas.find(t => t.id == tareaId);
                
                if (tareaActual && tareaActual.estado !== 'finalizada') {
                    const nuevoTiempoInfo = calcularTiempoRestanteInteligente(tareaActual);
                    this.data()[7] = nuevoTiempoInfo.texto;
                    
                    // Actualizar clase de la fila
                    const nodo = this.node();
                    nodo.className = nodo.className.replace(/table-(danger|warning|success)/g, '');
                    const nuevaClase = getFilaClass(nuevoTiempoInfo.segundos);
                    if (nuevaClase) nodo.classList.add(nuevaClase);
                }
            });
            tabla.draw(false);
        }, 60000); // Actualizar cada minuto
    }
}
/**
 * Ver detalle de una tarea
 */
window.verDetalleTarea = function(id) {
    fetch(`../back/empleado/tarea/${id}`)
        .then(response => response.json())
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
                    linkArchivo.href = '../' + t.urldoc;
                    linkArchivo.textContent = 'Ver archivo de soporte';
                    divArchivoSoporte.style.display = 'block';
                } else {
                    divArchivoSoporte.style.display = 'none';
                }
                
                const modal = new bootstrap.Modal(document.getElementById('modalDetalleTarea'));
                modal.show();
            } else {
                alert('No se pudo cargar el detalle de la tarea');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error de conexión al cargar el detalle');
        });
}

/**
 * Cambiar estado de una tarea
 */
window.cambiarEstadoTarea = function(id, nuevoEstado) {
    const estadoTexto = {
        'asignada': 'asignada',
        'en_proceso': 'en proceso',
        'finalizada': 'finalizada'
    };
    
    if (!confirm(`¿Está seguro de cambiar el estado de la tarea a "${estadoTexto[nuevoEstado]}"?`)) {
        return;
    }

    fetch(`../back/empleado/tarea/${id}/estado`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ estado: nuevoEstado }),
        credentials: 'same-origin'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(`Tarea cambiada a "${estadoTexto[nuevoEstado]}" exitosamente`);
            cargarTareas(); // Recargar las tareas
        } else {
            alert('Error al cambiar el estado: ' + (data.error || 'Error desconocido'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error de conexión al cambiar el estado');
    });
}

/**
 * Abrir modal para finalizar tarea con soporte
 */
window.abrirModalFinalizar = function(id) {
    tareaFinalizarActual = id;
    
    // Limpiar formulario
    document.getElementById('formFinalizarTarea').reset();
    
    // Mostrar modal
    const modal = new bootstrap.Modal(document.getElementById('modalFinalizarTarea'));
    modal.show();
}

/**
 * Finalizar tarea con soporte
 */
function finalizarTareaConSoporte() {
    if (!tareaFinalizarActual) {
        alert('Error: No se ha seleccionado ninguna tarea');
        return;
    }

    const btnFinalizar = document.getElementById('btnConfirmarFinalizar');
    const formData = new FormData();
    
    // Agregar archivo si se seleccionó
    const archivoInput = document.getElementById('archivoSoporte');
    if (archivoInput.files[0]) {
        formData.append('soporte', archivoInput.files[0]);
    }

    // Agregar observaciones si hay
    const observaciones = document.getElementById('observacionesFinal').value;
    if (observaciones.trim() !== '') {
        formData.append('observaciones', observaciones);
    }

    // Mostrar loading
    btnFinalizar.disabled = true;
    btnFinalizar.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Finalizando...';

    // Enviar petición
    fetch(`../back/empleado/tarea/${tareaFinalizarActual}/finalizar`, {
        method: 'POST',
        body: formData,
        credentials: 'same-origin'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Mostrar mensaje de éxito
            alert('Tarea finalizada exitosamente' + (data.archivo_subido ? ' con archivo de soporte' : ''));
            
            // Cerrar modal
            bootstrap.Modal.getInstance(document.getElementById('modalFinalizarTarea')).hide();
            
            // Recargar tareas
            cargarTareas();
            
            // Resetear variable
            tareaFinalizarActual = null;
        } else {
            alert('Error al finalizar la tarea: ' + (data.error || 'Error desconocido'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error de conexión al finalizar la tarea');
    })
    .finally(() => {
        // Restaurar botón
        btnFinalizar.disabled = false;
        btnFinalizar.innerHTML = '<i class="fas fa-check"></i> Finalizar Tarea';
    });
}

// Configurar eventos al cargar el DOM
document.addEventListener('DOMContentLoaded', function() {
    // Cargar información del empleado
    fetchInfoEmpleado();
    
    // Cargar tareas
    cargarTareas();
    
    // Configurar eventos de las pestañas
    const tabs = document.querySelectorAll('.nav-link[data-bs-toggle="tab"]');
    tabs.forEach(tab => {
        tab.addEventListener('click', function(e) {
            const target = e.target.getAttribute('data-bs-target');
            const gestion = target ? target.replace('#', '') : 'todas';
            
            // Pequeño delay para permitir que la pestaña cambie
            setTimeout(() => {
                mostrarTareas(gestion);
            }, 100);
        });
    });

    // Mejorar textarea de observaciones con funcionalidad de fecha automática
    document.addEventListener('shown.bs.modal', function(e) {
        if (e.target.id === 'modalFinalizarTarea') {
            const textarea = document.getElementById('observacionesFinal');
            if (textarea) {
                textarea.addEventListener('keydown', function(event) {
                    if (event.ctrlKey && event.key === 'Enter') {
                        agregarFechaActualFinalizar(this);
                    }
                });
            }
        }
    });
    
    // Configurar botón de finalizar
    const btnConfirmarFinalizar = document.getElementById('btnConfirmarFinalizar');
    if (btnConfirmarFinalizar) {
        btnConfirmarFinalizar.addEventListener('click', finalizarTareaConSoporte);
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
            }
        });
    }
});

/**
 * Agregar fecha actual al textarea de observaciones finales
 */
function agregarFechaActualFinalizar(textarea) {
    const ahora = new Date();
    
    // Convertir a hora de Colombia (UTC-5)
    const colombiaOffset = -5 * 60;
    const utc = ahora.getTime() + (ahora.getTimezoneOffset() * 60000);
    const fechaColombia = new Date(utc + (colombiaOffset * 60000));
    
    const fechaFormateada = fechaColombia.toLocaleString('es-CO', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hour12: false
    });
    
    const textoConFecha = `[${fechaFormateada}] `;
    
    // Insertar en la posición del cursor
    const inicio = textarea.selectionStart;
    const fin = textarea.selectionEnd;
    const textoAnterior = textarea.value.substring(0, inicio);
    const textoPosterior = textarea.value.substring(fin);
    
    textarea.value = textoAnterior + textoConFecha + textoPosterior;
    
    // Posicionar el cursor después del texto insertado
    const nuevaPosicion = inicio + textoConFecha.length;
    textarea.setSelectionRange(nuevaPosicion, nuevaPosicion);
    textarea.focus();
}


