/**
 * Reportes JavaScript - Sistema de Gestión de Tareas
 * Maneja la funcionalidad de reportes con DataTables, Chart.js y filtros
 */

class ReportesManager {
    constructor() {
        this.currentChart = null;
        this.currentTable = null;
        this.empleados = [];
        this.actividades = [];
        this.charts = {}; // Para almacenar múltiples gráficos
        
        this.init();
    }
    
    init() {
        console.log('Inicializando Reportes Manager...');
        
        // Configurar botones de tipos de reporte
        this.configurarBotonesReporte();
        
        // Configurar formularios de búsqueda
        this.configurarFormularios();
        
        // Cargar datos iniciales
        this.cargarEmpleados();
        
        // Configurar fechas por defecto
        this.configurarFechasPorDefecto();
    }
    
    /**
     * Configurar botones de selección de tipo de reporte
     */
    configurarBotonesReporte() {
        // Reporte por empleado
        const btnReporteEmpleado = document.getElementById('btnReporteEmpleado');
        if (btnReporteEmpleado) {
            btnReporteEmpleado.addEventListener('click', () => {
                this.mostrarSeccion('reporteEmpleadoSection');
                this.activarBoton(btnReporteEmpleado);
            });
        }
        
        // Reporte general
        const btnReporteGeneral = document.getElementById('btnReporteGeneral');
        if (btnReporteGeneral) {
            btnReporteGeneral.addEventListener('click', () => {
                this.mostrarSeccion('reporteGeneralSection');
                this.activarBoton(btnReporteGeneral);
            });
        }
        
        // Reporte por fecha/estado
        const btnReporteFecha = document.getElementById('btnReporteFecha');
        if (btnReporteFecha) {
            btnReporteFecha.addEventListener('click', () => {
                this.mostrarSeccion('reporteFechaSection');
                this.activarBoton(btnReporteFecha);
            });
        }
    }
    
    /**
     * Configurar formularios de búsqueda
     */
    configurarFormularios() {
        // Reporte por empleado
        const btnBuscarReporte = document.getElementById('btnBuscarReporte');
        if (btnBuscarReporte) {
            btnBuscarReporte.addEventListener('click', () => {
                this.buscarReporteEmpleado();
            });
        }
        
        // Reporte general
        const btnBuscarReporteGeneral = document.getElementById('btnBuscarReporteGeneral');
        if (btnBuscarReporteGeneral) {
            btnBuscarReporteGeneral.addEventListener('click', () => {
                this.buscarReporteGeneral();
            });
        }
        
        // Reporte por fecha/estado
        const btnBuscarReporteFecha = document.getElementById('btnBuscarReporteFecha');
        if (btnBuscarReporteFecha) {
            btnBuscarReporteFecha.addEventListener('click', () => {
                this.buscarReporteFecha();
            });
        }
    }
    
    /**
     * Mostrar sección específica de reporte
     */
    mostrarSeccion(seccionId) {
        // Ocultar todas las secciones
        const secciones = ['reporteEmpleadoSection', 'reporteGeneralSection', 'reporteFechaSection'];
        secciones.forEach(seccion => {
            const elemento = document.getElementById(seccion);
            if (elemento) {
                elemento.style.display = 'none';
            }
        });
        
        // Mostrar sección seleccionada
        const seccionActiva = document.getElementById(seccionId);
        if (seccionActiva) {
            seccionActiva.style.display = 'block';
        }
        
        // Limpiar tabla y gráfico anterior
        this.limpiarReporte();
    }
    
    /**
     * Activar botón seleccionado
     */
    activarBoton(botonActivo) {
        // Remover clase activa de todos los botones
        const botones = ['btnReporteEmpleado', 'btnReporteGeneral', 'btnReporteFecha'];
        botones.forEach(btnId => {
            const btn = document.getElementById(btnId);
            if (btn) {
                btn.classList.remove('btn-warning');
                btn.classList.add('bg-yellow-soft', 'text-dark');
            }
        });
        
        // Activar botón seleccionado
        if (botonActivo) {
            botonActivo.classList.remove('bg-yellow-soft', 'text-dark');
            botonActivo.classList.add('btn-warning');
        }
    }
    
    /**
     * Configurar fechas por defecto (último mes)
     */
    configurarFechasPorDefecto() {
        const hoy = new Date();
        const unMesAtras = new Date();
        unMesAtras.setMonth(unMesAtras.getMonth() - 1);
        
        const fechaHoy = hoy.toISOString().split('T')[0];
        const fechaUnMesAtras = unMesAtras.toISOString().split('T')[0];
        
        // Reporte por empleado
        const fechaInicio = document.getElementById('fechaInicio');
        const fechaFin = document.getElementById('fechaFin');
        if (fechaInicio) fechaInicio.value = fechaUnMesAtras;
        if (fechaFin) fechaFin.value = fechaHoy;
        
        // Reporte general
        const fechaInicioGeneral = document.getElementById('fechaInicioGeneral');
        const fechaFinGeneral = document.getElementById('fechaFinGeneral');
        if (fechaInicioGeneral) fechaInicioGeneral.value = fechaUnMesAtras;
        if (fechaFinGeneral) fechaFinGeneral.value = fechaHoy;
        
        // Reporte por fecha
        const fechaInicioFecha = document.getElementById('fechaInicioFecha');
        const fechaFinFecha = document.getElementById('fechaFinFecha');
        if (fechaInicioFecha) fechaInicioFecha.value = fechaUnMesAtras;
        if (fechaFinFecha) fechaFinFecha.value = fechaHoy;
    }
    
    /**
     * Cargar lista de empleados
     */
    async cargarEmpleados() {
        try {
            console.log('Cargando empleados...');
            const response = await fetch('../back/routes/web.php?action=obtener_empleados', {
                method: 'GET',
                credentials: 'same-origin'
            });
            
            console.log('Response status:', response.status);
            
            if (response.ok) {
                const data = await response.json();
                console.log('Data recibida:', data);
                
                if (data.success) {
                    this.empleados = data.empleados || [];
                    console.log('Empleados cargados:', this.empleados);
                    this.actualizarSelectEmpleados();
                } else {
                    console.error('Error en respuesta:', data.error);
                    alert('Error al cargar empleados: ' + (data.error || 'Error desconocido'));
                }
            } else {
                console.error('Error HTTP:', response.status, response.statusText);
                const text = await response.text();
                console.error('Response text:', text);
                alert('Error de conexión al cargar empleados (HTTP ' + response.status + ')');
            }
        } catch (error) {
            console.error('Error al cargar empleados:', error);
            alert('Error de conexión al cargar empleados: ' + error.message);
        }
    }
    
    /**
     * Actualizar select de empleados
     */
    actualizarSelectEmpleados() {
        const selectEmpleado = document.getElementById('selectEmpleado');
        if (selectEmpleado && this.empleados.length > 0) {
            // Limpiar opciones existentes (excepto la primera)
            selectEmpleado.innerHTML = '<option value="">Seleccione empleado</option>';
            
            // Agregar empleados
            this.empleados.forEach(empleado => {
                const option = document.createElement('option');
                option.value = empleado.nombre || empleado.id;
                option.textContent = empleado.nombre || `Empleado ${empleado.id}`;
                selectEmpleado.appendChild(option);
            });
        }
    }
    
    /**
     * Buscar reporte por empleado
     */
    async buscarReporteEmpleado() {
        const empleado = document.getElementById('selectEmpleado').value;
        const fechaInicio = document.getElementById('fechaInicio').value;
        const fechaFin = document.getElementById('fechaFin').value;
        
        if (!empleado) {
            alert('Por favor seleccione un empleado');
            return;
        }
        
        if (!fechaInicio || !fechaFin) {
            alert('Por favor seleccione el rango de fechas');
            return;
        }
        
        try {
            this.mostrarCargando('tablaActividades');
            
            console.log('Enviando datos:', { empleado, fechaInicio, fechaFin });
            
            const response = await fetch('../back/routes/web.php?action=reporte_empleado', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    empleado: empleado,
                    fechaInicio: fechaInicio,
                    fechaFin: fechaFin
                }),
                credentials: 'same-origin'
            });
            
            console.log('Response status:', response.status);
            
            if (response.ok) {
                const data = await response.json();
                console.log('Data recibida:', data);
                
                if (data.success) {
                    this.mostrarTablaActividades(data.actividades, 'tablaActividades');
                    this.mostrarGraficoEstados(data.estadisticas, 'graficoEstados');
                } else {
                    alert(data.error || 'Error al cargar el reporte');
                }
            } else {
                const text = await response.text();
                console.error('Error HTTP:', response.status, text);
                alert('Error de servidor (HTTP ' + response.status + '): ' + text.substring(0, 200));
            }
            
        } catch (error) {
            console.error('Error al buscar reporte por empleado:', error);
            alert('Error de conexión al buscar el reporte: ' + error.message);
        }
    }
    
    /**
     * Buscar reporte general
     */
    async buscarReporteGeneral() {
        const fechaInicio = document.getElementById('fechaInicioGeneral').value;
        const fechaFin = document.getElementById('fechaFinGeneral').value;
        
        if (!fechaInicio || !fechaFin) {
            alert('Por favor seleccione el rango de fechas');
            return;
        }
        
        try {
            this.mostrarCargando('tablaActividadesGeneral');
            
            const response = await fetch('../back/routes/web.php?action=reporte_general', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    fechaInicio: fechaInicio,
                    fechaFin: fechaFin
                }),
                credentials: 'same-origin'
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.mostrarTablaActividadesGeneral(data.actividades, 'tablaActividadesGeneral');
                this.mostrarGraficoEstados(data.estadisticas, 'graficoGeneral');
            } else {
                alert(data.error || 'Error al cargar el reporte');
            }
            
        } catch (error) {
            console.error('Error al buscar reporte general:', error);
            alert('Error de conexión al buscar el reporte');
        }
    }
    
    /**
     * Buscar reporte por fecha/estado
     */
    async buscarReporteFecha() {
        const fechaInicio = document.getElementById('fechaInicioFecha').value;
        const fechaFin = document.getElementById('fechaFinFecha').value;
        const estado = document.getElementById('estadoFecha').value;
        
        if (!fechaInicio || !fechaFin) {
            alert('Por favor seleccione el rango de fechas');
            return;
        }
        
        try {
            this.mostrarCargando('tablaActividadesFecha');
            
            const response = await fetch('../back/routes/web.php?action=reporte_fecha', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    fechaInicio: fechaInicio,
                    fechaFin: fechaFin,
                    estado: estado
                }),
                credentials: 'same-origin'
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.mostrarTablaActividadesGeneral(data.actividades, 'tablaActividadesFecha');
                // Almacenar actividades para el gráfico temporal
                this.actividadesFecha = data.actividades;
                this.mostrarGraficoEstados(data.estadisticas, 'graficoFecha');
            } else {
                alert(data.error || 'Error al cargar el reporte');
            }
            
        } catch (error) {
            console.error('Error al buscar reporte por fecha:', error);
            alert('Error de conexión al buscar el reporte');
        }
    }
    
    /**
     * Mostrar tabla de actividades (reporte por empleado)
     */
    mostrarTablaActividades(actividades, tablaId) {
        const tabla = document.getElementById(tablaId);
        if (!tabla) return;
        
        const tbody = tabla.querySelector('tbody');
        if (!tbody) return;
        
        // Almacenar actividades para exportación
        this.actividades = actividades;
        
        // Limpiar tabla
        tbody.innerHTML = '';
        
        if (actividades.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center">No se encontraron actividades</td></tr>';
            return;
        }
        
        // Llenar tabla
        actividades.forEach(actividad => {
            const fila = document.createElement('tr');
            
            const estadoClass = this.getEstadoClass(actividad.estado);
            
            fila.innerHTML = `
                <td>${actividad.gestion || '-'}</td>
                <td>${actividad.dependencia || '-'}</td>
                <td title="${actividad.contenido || '-'}">${(actividad.contenido || '-').substring(0, 50)}${(actividad.contenido || '').length > 50 ? '...' : ''}</td>
                <td><span class="badge ${estadoClass}">${actividad.estado || 'Sin estado'}</span></td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="window.reportesManager.verDetalleActividad(${actividad.id || 0})" title="Ver detalle completo">
                        <i class="fas fa-eye"></i> Ver
                    </button>
                </td>
            `;
            
            tbody.appendChild(fila);
        });
        
        // Inicializar DataTable si está disponible
        this.inicializarDataTable(tablaId);
    }
    
    /**
     * Mostrar tabla de actividades general (con empleado)
     */
    mostrarTablaActividadesGeneral(actividades, tablaId) {
        const tabla = document.getElementById(tablaId);
        if (!tabla) return;
        
        const tbody = tabla.querySelector('tbody');
        if (!tbody) return;
        
        // Almacenar actividades para exportación
        this.actividadesGeneral = actividades;
        
        // Limpiar tabla
        tbody.innerHTML = '';
        
        if (actividades.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center">No se encontraron actividades</td></tr>';
            return;
        }
        
        // Llenar tabla
        actividades.forEach(actividad => {
            const fila = document.createElement('tr');
            
            const estadoClass = this.getEstadoClass(actividad.estado);
            
            fila.innerHTML = `
                <td>${actividad.empleado || '-'}</td>
                <td>${actividad.gestion || '-'}</td>
                <td>${actividad.dependencia || '-'}</td>
                <td title="${actividad.contenido || '-'}">${(actividad.contenido || '-').substring(0, 40)}${(actividad.contenido || '').length > 40 ? '...' : ''}</td>
                <td><span class="badge ${estadoClass}">${actividad.estado || 'Sin estado'}</span></td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="window.reportesManager.verDetalleActividad(${actividad.id || 0})" title="Ver detalle completo">
                        <i class="fas fa-eye"></i> Ver
                    </button>
                </td>
            `;
            
            tbody.appendChild(fila);
        });
        
        // Inicializar DataTable si está disponible
        this.inicializarDataTable(tablaId);
    }
    
    /**
     * Mostrar gráfico de estados
     */
    mostrarGraficoEstados(estadisticas, canvasId) {
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;
        
        // Destruir gráfico anterior si existe para este canvas específico
        if (this.charts[canvasId]) {
            this.charts[canvasId].destroy();
        }
        
        // Hacer el canvas 50% más grande manteniendo responsive
        canvas.style.height = '300px'; // Aumentado de 200px a 300px
        canvas.style.width = '100%';
        
        // Determinar tipo de gráfico según el canvas
        let tipoGrafico = 'doughnut'; // Por defecto
        let titulo = 'Distribución por Estados';
        let configuracionEspecifica = {};
        let datosGrafico = {};
        
        if (canvasId === 'graficoEstados') {
            // Gráfico circular (doughnut) para reporte por empleado
            tipoGrafico = 'doughnut';
            titulo = 'Estados de Actividades por Empleado';
            configuracionEspecifica = {
                cutout: '50%'
            };
            datosGrafico = this.prepararDatosEstadisticas(estadisticas);
        } else if (canvasId === 'graficoGeneral') {
            // Gráfico de barras para reporte general
            tipoGrafico = 'bar';
            titulo = 'Distribución General de Estados';
            configuracionEspecifica = {
                indexAxis: 'y', // Barras horizontales
                scales: {
                    x: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0,0,0,0.1)'
                        }
                    },
                    y: {
                        grid: {
                            display: false
                        }
                    }
                }
            };
            datosGrafico = this.prepararDatosEstadisticas(estadisticas);
        } else if (canvasId === 'graficoFecha') {
            // Gráfico de líneas para reporte por fecha
            tipoGrafico = 'line';
            titulo = 'Evolución de Estados por Fecha';
            configuracionEspecifica = {
                scales: {
                    x: {
                        title: {
                            display: true,
                            text: 'Fecha de Registro'
                        },
                        grid: {
                            color: 'rgba(0,0,0,0.1)'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Cantidad de Actividades'
                        },
                        grid: {
                            color: 'rgba(0,0,0,0.1)'
                        }
                    }
                },
                elements: {
                    point: {
                        radius: 6,
                        hoverRadius: 8
                    },
                    line: {
                        tension: 0.2,
                        borderWidth: 3
                    }
                }
            };
            datosGrafico = this.prepararDatosTemporales();
        }
        
        // Configuración base del gráfico
        const configuracionBase = {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: tipoGrafico === 'line' ? 'top' : (tipoGrafico === 'bar' ? 'top' : 'bottom'),
                    labels: {
                        padding: 20,
                        usePointStyle: true
                    }
                },
                title: {
                    display: true,
                    text: titulo,
                    font: {
                        size: 16,
                        weight: 'bold'
                    },
                    padding: 20
                },
                tooltip: {
                    backgroundColor: 'rgba(0,0,0,0.8)',
                    titleColor: 'white',
                    bodyColor: 'white',
                    borderColor: 'rgba(255,255,255,0.3)',
                    borderWidth: 1
                }
            },
            animation: {
                animateScale: true,
                animateRotate: true
            }
        };
        
        // Combinar configuraciones
        const configuracionFinal = {
            ...configuracionBase,
            ...configuracionEspecifica
        };
        
        // Para gráfico de barras, no mostrar leyenda
        if (tipoGrafico === 'bar') {
            configuracionFinal.plugins.legend.display = false;
        }
        
        // Crear gráfico
        const ctx = canvas.getContext('2d');
        this.charts[canvasId] = new Chart(ctx, {
            type: tipoGrafico,
            data: datosGrafico,
            options: configuracionFinal
        });
    }
    
    /**
     * Preparar datos de estadísticas para gráficos simples (dona, barras)
     */
    prepararDatosEstadisticas(estadisticas) {
        const labels = [];
        const datos = [];
        const colores = [];
        
        if (estadisticas && typeof estadisticas === 'object') {
            Object.keys(estadisticas).forEach(estado => {
                labels.push(estado);
                datos.push(estadisticas[estado]);
                colores.push(this.getEstadoColor(estado));
            });
        }
        
        return {
            labels: labels,
            datasets: [{
                data: datos,
                backgroundColor: colores,
                borderWidth: 2,
                borderColor: '#fff',
                hoverBorderWidth: 3
            }]
        };
    }
    
    /**
     * Preparar datos temporales para gráfico de líneas
     */
    prepararDatosTemporales() {
        // Usar actividades del reporte de fecha, o general, o empleado como fallback
        const actividades = this.actividadesFecha || this.actividadesGeneral || this.actividades || [];
        
        if (actividades.length === 0) {
            return {
                labels: [],
                datasets: []
            };
        }
        
        // Agrupar por fecha y estado
        const datosTemporales = {};
        
        actividades.forEach(actividad => {
            const fecha = actividad.fecha_creacion ? actividad.fecha_creacion.split(' ')[0] : new Date().toISOString().split('T')[0];
            const estado = actividad.estado || 'Asignado';
            
            if (!datosTemporales[fecha]) {
                datosTemporales[fecha] = {
                    'Asignado': 0,
                    'Iniciada': 0,
                    'Finalizada': 0
                };
            }
            
            datosTemporales[fecha][estado]++;
        });
        
        // Ordenar fechas
        const fechasOrdenadas = Object.keys(datosTemporales).sort();
        
        // Formatear fechas para mostrar
        const fechasFormateadas = fechasOrdenadas.map(fecha => {
            const [year, month, day] = fecha.split('-');
            return `${day}/${month}`;
        });
        
        // Preparar datasets para cada estado
        const datasets = [
            {
                label: 'Asignado',
                data: fechasOrdenadas.map(fecha => datosTemporales[fecha]['Asignado']),
                borderColor: this.getEstadoColor('Asignado'),
                backgroundColor: this.getEstadoColor('Asignado'),
                fill: false,
                tension: 0.2,
                pointRadius: 6,
                pointHoverRadius: 8,
                borderWidth: 3
            },
            {
                label: 'Iniciada',
                data: fechasOrdenadas.map(fecha => datosTemporales[fecha]['Iniciada']),
                borderColor: this.getEstadoColor('Iniciada'),
                backgroundColor: this.getEstadoColor('Iniciada'),
                fill: false,
                tension: 0.2,
                pointRadius: 6,
                pointHoverRadius: 8,
                borderWidth: 3
            },
            {
                label: 'Finalizada',
                data: fechasOrdenadas.map(fecha => datosTemporales[fecha]['Finalizada']),
                borderColor: this.getEstadoColor('Finalizada'),
                backgroundColor: this.getEstadoColor('Finalizada'),
                fill: false,
                tension: 0.2,
                pointRadius: 6,
                pointHoverRadius: 8,
                borderWidth: 3
            }
        ];
        
        return {
            labels: fechasFormateadas,
            datasets: datasets
        };
    }
    
    /**
     * Obtener clase CSS para estado
     */
    getEstadoClass(estado) {
        switch (estado?.toLowerCase()) {
            case 'asignado':
                return 'bg-warning text-dark';
            case 'iniciada':
                return 'bg-info text-white';
            case 'finalizada':
                return 'bg-success text-white';
            default:
                return 'bg-secondary text-white';
        }
    }
    
    /**
     * Obtener color para gráfico según estado
     */
    getEstadoColor(estado) {
        switch (estado?.toLowerCase()) {
            case 'asignado':
                return '#ffc107';
            case 'iniciada':
                return '#0dcaf0';
            case 'finalizada':
                return '#198754';
            default:
                return '#6c757d';
        }
    }
    
    /**
     * Ver detalle de actividad
     */
    async verDetalleActividad(actividadId) {
        try {
            const response = await fetch(`../back/routes/web.php?action=detalle_actividad&id=${actividadId}`, {
                method: 'GET',
                credentials: 'same-origin'
            });
            
            const data = await response.json();
            
            if (data.success && data.actividad) {
                this.mostrarModalDetalle(data.actividad);
            } else {
                alert('Error al cargar el detalle de la actividad');
            }
            
        } catch (error) {
            console.error('Error al ver detalle:', error);
            alert('Error de conexión al cargar el detalle');
        }
    }
    
    /**
     * Mostrar modal con detalle de actividad
     */
    mostrarModalDetalle(actividad) {
        const modal = document.getElementById('modalVerActividad');
        const detalleDiv = document.getElementById('detalleActividad');
        
        if (!modal || !detalleDiv) return;
        
        const estadoClass = this.getEstadoClass(actividad.estado);
        
        detalleDiv.innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <h6><i class="fas fa-info-circle"></i> Información General</h6>
                    <p><strong>Gestión:</strong> ${actividad.gestion || '-'}</p>
                    <p><strong>Dependencia:</strong> ${actividad.dependencia || '-'}</p>
                    <p><strong>Estado:</strong> <span class="badge ${estadoClass}">${actividad.estado || 'Sin estado'}</span></p>
                    <p><strong>Periodo:</strong> ${actividad.periodo || '-'}</p>
                </div>
                <div class="col-md-6">
                    <h6><i class="fas fa-calendar-alt"></i> Fechas</h6>
                    <p><strong>Fecha de registro:</strong> ${actividad.fecha_creacion || '-'}</p>
                    <p><strong>Fecha de inicio:</strong> ${actividad.fecha_inicio || '-'}</p>
                    <p><strong>Fecha de fin:</strong> ${actividad.fecha_fin || '-'}</p>
                    <p><strong>Empleado asignado:</strong> ${actividad.empleado || '-'}</p>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-12">
                    <h6><i class="fas fa-tasks"></i> Contenido de la Tarea</h6>
                    <p class="border p-3 bg-light">${actividad.contenido || 'Sin contenido disponible'}</p>
                </div>
            </div>
            
            ${actividad.observaciones ? `
            <div class="row mt-3">
                <div class="col-12">
                    <h6><i class="fas fa-sticky-note"></i> Observaciones durante el Proceso</h6>
                    <div class="border p-3 bg-info bg-opacity-10">
                        <pre style="white-space: pre-wrap; font-family: inherit; margin: 0;">${actividad.observaciones}</pre>
                    </div>
                </div>
            </div>
            ` : ''}
            
            ${actividad.observaciones_finales ? `
            <div class="row mt-3">
                <div class="col-12">
                    <h6><i class="fas fa-flag-checkered"></i> Observaciones Finales</h6>
                    <div class="border p-3 bg-success bg-opacity-10">
                        <pre style="white-space: pre-wrap; font-family: inherit; margin: 0;">${actividad.observaciones_finales}</pre>
                    </div>
                </div>
            </div>
            ` : ''}
            
            ${actividad.urldoc ? `
            <div class="row mt-3">
                <div class="col-12">
                    <h6><i class="fas fa-paperclip"></i> Documento de Soporte</h6>
                    <div class="border p-3 bg-warning bg-opacity-10">
                        <a href="../${actividad.urldoc}" target="_blank" class="btn btn-outline-primary">
                            <i class="fas fa-download"></i> Descargar Archivo de Soporte
                        </a>
                        <small class="d-block mt-2 text-muted">
                            Archivo: ${actividad.urldoc.split('/').pop()}
                        </small>
                    </div>
                </div>
            </div>
            ` : ''}
        `;
        
        // Mostrar modal
        const bsModal = new bootstrap.Modal(modal);
        bsModal.show();
    }
    
    /**
     * Inicializar DataTable si jQuery y DataTables están disponibles
     */
    inicializarDataTable(tablaId) {
        if (typeof $ !== 'undefined' && $.fn.DataTable) {
            // Destruir DataTable anterior si existe
            if (this.currentTable) {
                this.currentTable.destroy();
            }
            
            // Obtener datos actuales para exportación
            const datosCompletos = this.prepararDatosParaExportacion();
            
            // Inicializar nuevo DataTable con botones de exportación mejorados
            this.currentTable = $(`#${tablaId}`).DataTable({
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
                },
                responsive: true,
                pageLength: 10,
                order: [[0, 'desc']],
                dom: 'Bfrtip',
                buttons: [
                    {
                        extend: 'copy',
                        text: '<i class="fas fa-copy"></i> Copiar Todo',
                        className: 'btn btn-info btn-sm me-1',
                        title: 'Reporte de Actividades - ' + new Date().toLocaleDateString(),
                        action: (e, dt, button, config) => {
                            this.exportarDatosCompletos('copy');
                        }
                    },
                    {
                        extend: 'csv',
                        text: '<i class="fas fa-file-csv"></i> Exportar CSV',
                        className: 'btn btn-success btn-sm me-1',
                        title: 'reporte_actividades_' + new Date().toISOString().split('T')[0],
                        action: (e, dt, button, config) => {
                            this.exportarDatosCompletos('csv');
                        }
                    },
                    {
                        extend: 'print',
                        text: '<i class="fas fa-print"></i> Imprimir Todo',
                        className: 'btn btn-primary btn-sm',
                        title: 'Reporte de Actividades',
                        action: (e, dt, button, config) => {
                            this.imprimirReporteCompleto();
                        }
                    }
                ],
                // Deshabilitar exportaciones por defecto
                initComplete: function() {
                    // Ocultar cualquier botón adicional que se genere automáticamente
                    $('.dt-buttons .btn:not(.btn-info):not(.btn-success):not(.btn-primary)').hide();
                }
            });
        }
    }
    
    /**
     * Mostrar indicador de carga
     */
    mostrarCargando(tablaId) {
        const tabla = document.getElementById(tablaId);
        if (!tabla) return;
        
        const tbody = tabla.querySelector('tbody');
        if (tbody) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center"><i class="fas fa-spinner fa-spin"></i> Cargando...</td></tr>';
        }
    }
    
    /**
     * Limpiar reporte actual
     */
    limpiarReporte() {
        // Destruir todos los gráficos
        Object.keys(this.charts).forEach(canvasId => {
            if (this.charts[canvasId]) {
                this.charts[canvasId].destroy();
                delete this.charts[canvasId];
            }
        });
        
        // Destruir gráfico legacy si existe
        if (this.currentChart) {
            this.currentChart.destroy();
            this.currentChart = null;
        }
        
        // Destruir DataTable anterior
        if (this.currentTable) {
            this.currentTable.destroy();
            this.currentTable = null;
        }
    }
    
    /**
     * Preparar datos completos para exportación
     */
    prepararDatosParaExportacion() {
        if (!this.actividades || this.actividades.length === 0) {
            return [];
        }
        
        return this.actividades.map(actividad => ({
            'ID': actividad.id || '',
            'Empleado': actividad.empleado || '',
            'Gestión': actividad.gestion || '',
            'Dependencia': actividad.dependencia || '',
            'Contenido': actividad.contenido || '',
            'Estado': actividad.estado || '',
            'Periodo': actividad.periodo || '',
            'Fecha Registro': actividad.fecha_creacion || '',
            'Fecha Inicio': actividad.fecha_inicio || '',
            'Fecha Fin': actividad.fecha_fin || '',
            'Observaciones Proceso': actividad.observaciones || '',
            'Observaciones Finales': actividad.observaciones_finales || '',
            'Documento Soporte': actividad.urldoc || ''
        }));
    }
    
    /**
     * Exportar datos completos en diferentes formatos
     */
    exportarDatosCompletos(formato) {
        const datos = this.prepararDatosParaExportacion();
        
        if (datos.length === 0) {
            alert('No hay datos para exportar');
            return;
        }
        
        const fecha = new Date().toISOString().split('T')[0];
        const filename = `reporte_actividades_completo_${fecha}`;
        
        switch (formato) {
            case 'csv':
                this.exportarCSV(datos, filename);
                break;
            case 'copy':
                this.copiarDatos(datos);
                break;
            default:
                console.warn('Formato de exportación no soportado:', formato);
                break;
        }
    }
    
    /**
     * Exportar a CSV
     */
    exportarCSV(datos, filename) {
        if (datos.length === 0) return;
        
        const headers = Object.keys(datos[0]);
        let csvContent = '\uFEFF'; // BOM para UTF-8
        csvContent += headers.join(',') + '\n';
        
        datos.forEach(fila => {
            const valores = headers.map(header => {
                let valor = fila[header] || '';
                // Escapar comillas y agregar comillas si contiene comas
                valor = valor.toString().replace(/"/g, '""');
                if (valor.includes(',') || valor.includes('\n') || valor.includes('"')) {
                    valor = `"${valor}"`;
                }
                return valor;
            });
            csvContent += valores.join(',') + '\n';
        });
        
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = filename + '.csv';
        link.click();
    }
    
    /**
     * Exportar a Excel (usando SheetJS si está disponible)
     */
    exportarExcel(datos, filename) {
        // Si SheetJS está disponible, usarlo
        if (typeof XLSX !== 'undefined') {
            const ws = XLSX.utils.json_to_sheet(datos);
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'Reporte');
            XLSX.writeFile(wb, filename + '.xlsx');
        } else {
            // Fallback a CSV
            console.warn('SheetJS no disponible, exportando como CSV');
            this.exportarCSV(datos, filename);
        }
    }
    
    /**
     * Exportar a PDF
     */
    exportarPDF(datos, filename) {
        // Si jsPDF está disponible, usarlo
        if (typeof jsPDF !== 'undefined') {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF('landscape');
            
            // Título
            doc.setFontSize(16);
            doc.text('Reporte de Actividades', 20, 20);
            doc.setFontSize(10);
            doc.text(`Generado el: ${new Date().toLocaleDateString()}`, 20, 30);
            
            // Tabla
            const headers = Object.keys(datos[0]);
            const rows = datos.map(fila => headers.map(header => fila[header] || ''));
            
            if (typeof doc.autoTable !== 'undefined') {
                doc.autoTable({
                    head: [headers],
                    body: rows,
                    startY: 40,
                    styles: { fontSize: 8 },
                    columnStyles: {
                        0: { cellWidth: 15 }, // ID
                        1: { cellWidth: 25 }, // Empleado
                        2: { cellWidth: 20 }, // Gestión
                        3: { cellWidth: 25 }, // Dependencia
                        4: { cellWidth: 40 }, // Contenido
                        5: { cellWidth: 20 }, // Estado
                    }
                });
            }
            
            doc.save(filename + '.pdf');
        } else {
            alert('Funcionalidad de PDF no disponible. Use CSV o Excel.');
        }
    }
    
    /**
     * Copiar datos al portapapeles
     */
    copiarDatos(datos) {
        const headers = Object.keys(datos[0]);
        let texto = headers.join('\t') + '\n';
        
        datos.forEach(fila => {
            const valores = headers.map(header => fila[header] || '');
            texto += valores.join('\t') + '\n';
        });
        
        navigator.clipboard.writeText(texto).then(() => {
            alert('Datos copiados al portapapeles');
        }).catch(() => {
            // Fallback para navegadores antiguos
            const textArea = document.createElement('textarea');
            textArea.value = texto;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand('copy');
            document.body.removeChild(textArea);
            alert('Datos copiados al portapapeles');
        });
    }
    
    /**
     * Imprimir reporte completo
     */
    imprimirReporteCompleto() {
        const datos = this.prepararDatosParaExportacion();
        
        if (datos.length === 0) {
            alert('No hay datos para imprimir');
            return;
        }
        
        // Crear ventana de impresión
        const ventanaImpresion = window.open('', '_blank');
        const fecha = new Date().toLocaleDateString();
        
        let html = `
        <!DOCTYPE html>
        <html>
        <head>
            <title>Reporte de Actividades</title>
            <style>
                body { font-family: Arial, sans-serif; margin: 20px; }
                h1 { color: #333; text-align: center; }
                .info { text-align: center; margin-bottom: 20px; color: #666; }
                table { width: 100%; border-collapse: collapse; margin-top: 20px; }
                th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                th { background-color: #f2f2f2; font-weight: bold; }
                tr:nth-child(even) { background-color: #f9f9f9; }
                .observaciones { max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
                @media print {
                    table { font-size: 10px; }
                    th, td { padding: 4px; }
                }
            </style>
        </head>
        <body>
            <h1>Reporte de Actividades</h1>
            <div class="info">Generado el: ${fecha} | Total de registros: ${datos.length}</div>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Empleado</th>
                        <th>Gestión</th>
                        <th>Dependencia</th>
                        <th>Contenido</th>
                        <th>Estado</th>
                        <th>Periodo</th>
                        <th>Fecha Registro</th>
                        <th>Observaciones</th>
                        <th>Obs. Finales</th>
                        <th>Documento</th>
                    </tr>
                </thead>
                <tbody>
        `;
        
        datos.forEach(fila => {
            html += '<tr>';
            html += `<td>${fila.ID}</td>`;
            html += `<td>${fila.Empleado}</td>`;
            html += `<td>${fila.Gestión}</td>`;
            html += `<td>${fila.Dependencia}</td>`;
            html += `<td class="observaciones" title="${fila.Contenido}">${fila.Contenido}</td>`;
            html += `<td>${fila.Estado}</td>`;
            html += `<td>${fila.Periodo}</td>`;
            html += `<td>${fila['Fecha Registro']}</td>`;
            html += `<td class="observaciones" title="${fila['Observaciones Proceso']}">${fila['Observaciones Proceso']}</td>`;
            html += `<td class="observaciones" title="${fila['Observaciones Finales']}">${fila['Observaciones Finales']}</td>`;
            html += `<td>${fila['Documento Soporte'] ? 'Sí' : 'No'}</td>`;
            html += '</tr>';
        });
        
        html += `
                </tbody>
            </table>
        </body>
        </html>
        `;
        
        ventanaImpresion.document.write(html);
        ventanaImpresion.document.close();
        
        // Imprimir automáticamente
        ventanaImpresion.onload = function() {
            ventanaImpresion.print();
        };
    }
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM cargado, inicializando Reportes...');
    
    // Crear instancia global del gestor de reportes
    window.reportesManager = new ReportesManager();
});

// Limpiar al salir de la página
window.addEventListener('beforeunload', function() {
    if (window.reportesManager) {
        window.reportesManager.limpiarReporte();
    }
});
