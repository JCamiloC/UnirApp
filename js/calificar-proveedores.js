/**
 * Calificar Proveedores JavaScript - Sistema de Gestión de Tareas
 * Maneja la evaluación de proveedores con criterios múltiples y visualización radar
 */

class CalificarProveedoresManager {
    constructor() {
        this.currentChart = null;
        this.currentRadarChart = null;
        this.currentTable = null;
        this.evaluaciones = [];
        this.criterios = [
            'calidad', 'precio', 'tiempo', 'atencion', 
            'flexibilidad', 'comunicacion', 'cumplimiento'
        ];
        this.perfil = (window.__PERFIL__ || '').toLowerCase();
        this.plantillasAdmin = [];
        this.plantillasDisponibles = [];
        // Añadir referencias para gráficas adicionales
        this.currentRadarDetail = null;
        this.currentRadarLive = null;
        
        this.init();
    }
    
    init() {
        console.log('Inicializando Calificar Proveedores Manager...');
        
    // Configurar botones principales
        this.configurarBotonesPrincipales();
        
        // Configurar formulario de evaluación
        this.configurarFormularioEvaluacion();
        
        // Configurar eventos de calificación
        this.configurarEventosCalificacion();
        
        // Cargar datos iniciales
        this.cargarEvaluaciones();
        if (this.perfil === 'admin') {
            this.cargarSedesEnSelect('plantillaSede');
            this.listarPlantillasAdmin();
        }
        if (this.perfil === 'consejo') {
            this.listarPlantillasDisponibles();
        }
    }
    
    /**
     * Configurar botones principales de navegación
     */
    configurarBotonesPrincipales() {
        // ADMIN: Nueva Plantilla
        const btnNuevaPlantilla = document.getElementById('btnNuevaPlantilla');
        if (btnNuevaPlantilla) {
            btnNuevaPlantilla.addEventListener('click', () => {
                this.mostrarSeccion('nuevaPlantillaSection');
                this.activarBoton(btnNuevaPlantilla);
            });
        }
        const btnVerPlantillasAdmin = document.getElementById('btnVerPlantillasAdmin');
        if (btnVerPlantillasAdmin) {
            btnVerPlantillasAdmin.addEventListener('click', () => {
                this.mostrarSeccion('plantillasAdminSection');
                this.activarBoton(btnVerPlantillasAdmin);
                this.listarPlantillasAdmin();
            });
        }
        const btnListarDisponibles = document.getElementById('btnListarDisponibles');
        if (btnListarDisponibles) {
            btnListarDisponibles.addEventListener('click', () => {
                this.mostrarSeccion('plantillasDisponiblesSection');
                this.activarBoton(btnListarDisponibles);
                this.listarPlantillasDisponibles();
            });
        }
        
        // Ver Evaluaciones
        const btnVerEvaluaciones = document.getElementById('btnVerEvaluaciones');
        if (btnVerEvaluaciones) {
            btnVerEvaluaciones.addEventListener('click', () => {
                this.mostrarSeccion('verEvaluacionesSection');
                this.activarBoton(btnVerEvaluaciones);
                this.cargarTablaEvaluaciones();
            });
        }
        
        // Ranking
        const btnRankingProveedores = document.getElementById('btnRankingProveedores');
        if (btnRankingProveedores) {
            btnRankingProveedores.addEventListener('click', () => {
                this.mostrarSeccion('rankingProveedoresSection');
                this.activarBoton(btnRankingProveedores);
                this.cargarRanking();
            });
        }
        
        // Estadísticas
        const btnEstadisticas = document.getElementById('btnEstadisticas');
        if (btnEstadisticas) {
            btnEstadisticas.addEventListener('click', () => {
                this.mostrarSeccion('estadisticasSection');
                this.activarBoton(btnEstadisticas);
                this.cargarEstadisticas();
            });
        }
    }
    
    /**
     * Configurar formulario de evaluación
     */
    configurarFormularioEvaluacion() {
        const form = document.getElementById('formNuevaEvaluacion');
        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                this.guardarEvaluacion();
            });
        }
        
        const btnCancelar = document.getElementById('btnCancelarEvaluacion');
        if (btnCancelar) {
            btnCancelar.addEventListener('click', () => {
                this.limpiarFormulario();
                this.mostrarSeccion('');
            });
        }

        // ADMIN: formulario de plantilla
        const formPlantilla = document.getElementById('formNuevaPlantilla');
        if (formPlantilla) {
            formPlantilla.addEventListener('submit', (e) => {
                e.preventDefault();
                this.guardarPlantilla();
            });
        }
        const btnCancelarPlantilla = document.getElementById('btnCancelarPlantilla');
        if (btnCancelarPlantilla) {
            btnCancelarPlantilla.addEventListener('click', () => {
                document.getElementById('formNuevaPlantilla')?.reset();
                this.mostrarSeccion('plantillasAdminSection');
            });
        }
    }
    
    /**
     * Configurar eventos de calificación (radio buttons)
     */
    configurarEventosCalificacion() {
        this.criterios.forEach(criterio => {
            const radioButtons = document.querySelectorAll(`input[name="${criterio}"]`);
            radioButtons.forEach(radio => {
                radio.addEventListener('change', () => {
                    this.actualizarDisplayCalificacion(criterio, radio.value);
                    this.calcularPromedioTotal();
                    // Actualizar gráfica en vivo
                    this.renderRadarLive();
                });
            });
        });
        // Render inicial
        this.renderRadarLive();
    }
    
    /**
     * Mostrar sección específica
     */
    mostrarSeccion(seccionId) {
        // Ocultar todas las secciones
        const secciones = [
            'nuevaEvaluacionSection', 
            'verEvaluacionesSection', 
            'rankingProveedoresSection', 
            'estadisticasSection',
            'nuevaPlantillaSection',
            'plantillasAdminSection',
            'plantillasDisponiblesSection'
        ];
        
        secciones.forEach(seccion => {
            const elemento = document.getElementById(seccion);
            if (elemento) {
                elemento.style.display = 'none';
            }
        });
        
        // Mostrar sección seleccionada
        if (seccionId) {
            const seccionActiva = document.getElementById(seccionId);
            if (seccionActiva) {
                seccionActiva.style.display = 'block';
            }
        }
        
        // Limpiar gráficos anteriores
        this.limpiarGraficos();
    }
    
    /**
     * Activar botón seleccionado
     */
    activarBoton(botonActivo) {
        // Remover clase activa de todos los botones
        const botones = [
            'btnNuevaPlantilla', 'btnVerPlantillasAdmin', 'btnListarDisponibles',
            'btnVerEvaluaciones', 'btnRankingProveedores', 'btnEstadisticas'
        ];
        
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
     * Actualizar display de calificación individual
     */
    actualizarDisplayCalificacion(criterio, valor) {
        const display = document.getElementById(`${criterio}Display`);
        if (display) {
            display.textContent = valor;
        }
    }
    
    /**
     * Calcular promedio total
     */
    calcularPromedioTotal() {
        let suma = 0;
        let contador = 0;
        
        this.criterios.forEach(criterio => {
            const radioSeleccionado = document.querySelector(`input[name="${criterio}"]:checked`);
            if (radioSeleccionado) {
                suma += parseInt(radioSeleccionado.value);
                contador++;
            }
        });
        
        const promedio = contador > 0 ? (suma / contador).toFixed(1) : 0;
        const porcentaje = (promedio / 5) * 100;
        
        // Actualizar displays
        const promedioTotal = document.getElementById('promedioTotal');
        const barraProgreso = document.getElementById('barraProgreso');
        const clasificacionTexto = document.getElementById('clasificacionTexto');
        
        if (promedioTotal) promedioTotal.textContent = promedio;
        if (barraProgreso) {
            barraProgreso.style.width = `${porcentaje}%`;
            barraProgreso.setAttribute('aria-valuenow', porcentaje);
            
            // Cambiar color según la calificación
            barraProgreso.className = 'progress-bar';
            if (promedio >= 4.5) {
                barraProgreso.classList.add('bg-success');
            } else if (promedio >= 3.5) {
                barraProgreso.classList.add('bg-warning');
            } else {
                barraProgreso.classList.add('bg-danger');
            }
        }
        
        if (clasificacionTexto) {
            if (promedio >= 4.5) {
                clasificacionTexto.textContent = 'Excelente';
            } else if (promedio >= 3.5) {
                clasificacionTexto.textContent = 'Bueno';
            } else if (promedio >= 2.5) {
                clasificacionTexto.textContent = 'Regular';
            } else if (promedio > 0) {
                clasificacionTexto.textContent = 'Deficiente';
            } else {
                clasificacionTexto.textContent = 'Sin clasificar';
            }
        }
    }
    
    /**
     * Guardar evaluación
     */
    async guardarEvaluacion() {
        try {
            // Recopilar datos del formulario
            const datos = this.recopilarDatosFormulario();
            
            if (!this.validarDatos(datos)) {
                return;
            }
            
            const response = await fetch('../back/routes/web.php?action=guardar_evaluacion_proveedor', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(datos),
                credentials: 'same-origin'
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert('Evaluación guardada exitosamente');
                this.limpiarFormulario();
                this.cargarEvaluaciones();
                this.mostrarSeccion('verEvaluacionesSection');
                this.activarBoton(document.getElementById('btnVerEvaluaciones'));
            } else {
                alert(result.error || 'Error al guardar la evaluación');
            }
            
        } catch (error) {
            console.error('Error al guardar evaluación:', error);
            alert('Error de conexión al guardar la evaluación');
        }
    }
    
    /**
     * Recopilar datos del formulario
     */
    recopilarDatosFormulario() {
        const evalId = document.getElementById('evaluacionId');
        const datos = {
            nombreProveedor: document.getElementById('nombreProveedor').value,
            categoriaProveedor: document.getElementById('categoriaProveedor').value,
            observaciones: document.getElementById('observaciones').value,
            criterios: {},
            evaluacion_id: evalId && evalId.value ? parseInt(evalId.value) : undefined
        };
        
        this.criterios.forEach(criterio => {
            const radioSeleccionado = document.querySelector(`input[name="${criterio}"]:checked`);
            if (radioSeleccionado) {
                datos.criterios[criterio] = parseInt(radioSeleccionado.value);
            }
        });
        
        return datos;
    }
    
    /**
     * Validar datos del formulario
     */
    validarDatos(datos) {
    if (!datos.nombreProveedor?.toString().trim()) {
            alert('Por favor ingrese el nombre del proveedor');
            return false;
        }
        
    if (!datos.categoriaProveedor?.toString().trim()) {
            alert('Por favor seleccione una categoría');
            return false;
        }
        
        const criteriosCompletos = Object.keys(datos.criterios).length;
        if (criteriosCompletos < this.criterios.length) {
            alert('Por favor complete todas las calificaciones');
            return false;
        }
        
        return true;
    }
    
    /**
     * Limpiar formulario
     */
    limpiarFormulario() {
        const form = document.getElementById('formNuevaEvaluacion');
        if (form) {
            form.reset();
        }
        const evalId = document.getElementById('evaluacionId');
        if (evalId) evalId.value = '';
        // Limpiar displays
        this.criterios.forEach(criterio => {
            const display = document.getElementById(`${criterio}Display`);
            if (display) display.textContent = '-';
        });
        // Limpiar promedio total
        const promedioTotal = document.getElementById('promedioTotal');
        const barraProgreso = document.getElementById('barraProgreso');
        const clasificacionTexto = document.getElementById('clasificacionTexto');
        if (promedioTotal) promedioTotal.textContent = '0.0';
        if (barraProgreso) {
            barraProgreso.style.width = '0%';
            barraProgreso.className = 'progress-bar bg-success';
        }
        if (clasificacionTexto) clasificacionTexto.textContent = 'Sin clasificar';
        // Reset radar live
        this.renderRadarLive();
    }
    
    /**
     * Cargar evaluaciones existentes
     */
    async cargarEvaluaciones() {
        try {
            const response = await fetch('../back/routes/web.php?action=obtener_evaluaciones_proveedores', {
                method: 'GET',
                credentials: 'same-origin'
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.evaluaciones = result.evaluaciones || [];
            } else {
                console.error('Error al cargar evaluaciones:', result.error);
            }
            
        } catch (error) {
            console.error('Error al cargar evaluaciones:', error);
        }
    }

    // ========== ADMIN: Plantillas ==========
    async cargarSedesEnSelect(selectId) {
        try {
            const resp = await fetch('../back/routes/web.php?action=listar_sedes', { credentials: 'same-origin' });
            const res = await resp.json();
            const sel = document.getElementById(selectId);
            let sedes = [];
            if (Array.isArray(res)) sedes = res; else if (res && Array.isArray(res.sedes)) sedes = res.sedes;
            if (sel && sedes.length) {
                sel.innerHTML = '<option value="">Seleccione</option>' + sedes.map(s=>`<option value="${s.id}">${s.nombre}</option>`).join('');
            }
        } catch (e) { console.warn('No se pudieron cargar sedes', e); }
    }

    async guardarPlantilla() {
        const proveedor = document.getElementById('plantillaProveedor').value.trim();
        const categoria = document.getElementById('plantillaCategoria').value.trim();
        const sedeId = parseInt(document.getElementById('plantillaSede').value);
        const labels = [];
        for (let i=1;i<=7;i++){ labels.push(document.getElementById(`label${i}`)?.value.trim()); }
        if (!proveedor || !categoria || !sedeId) { alert('Proveedor, Categoría y Sede son requeridos'); return; }
        try {
            const response = await fetch('../back/routes/web.php?action=crear_plantilla_evaluacion', {
                method: 'POST', headers: {'Content-Type':'application/json'}, credentials:'same-origin',
                body: JSON.stringify({ proveedor, categoria, sede_id: sedeId, labels })
            });
            const res = await response.json();
            if (res.success) {
                alert('Plantilla creada');
                document.getElementById('formNuevaPlantilla')?.reset();
                this.listarPlantillasAdmin();
                this.mostrarSeccion('plantillasAdminSection');
            } else {
                alert(res.error || 'No se pudo crear');
            }
        } catch (e) { alert('Error de red'); }
    }

    async listarPlantillasAdmin() {
        try {
            const response = await fetch('../back/routes/web.php?action=listar_plantillas_admin', { credentials: 'same-origin' });
            const res = await response.json();
            if (res.success) {
                this.plantillasAdmin = res.plantillas || [];
                const tbody = document.getElementById('tbodyPlantillasAdmin');
                if (tbody) {
                    tbody.innerHTML = this.plantillasAdmin.map(p=>`<tr><td>${p.id}</td><td>${p.proveedor}</td><td>${p.categoria}</td><td>${p.sede_nombre||p.sede_id}</td><td>${p.fecha_creacion||''}</td></tr>`).join('');
                }
                this.inicializarDataTable('tablaPlantillasAdmin');
            }
        } catch (e) { console.error('Error listando plantillas', e); }
    }

    // ========== CONSEJO: Plantillas disponibles ==========
    async listarPlantillasDisponibles() {
        try {
            const response = await fetch('../back/routes/web.php?action=listar_plantillas_disponibles', { credentials: 'same-origin' });
            const res = await response.json();
            if (res.success) {
                this.plantillasDisponibles = res.plantillas || [];
                const tbody = document.getElementById('tbodyPlantillasConsejo');
                if (tbody) {
                    tbody.innerHTML = this.plantillasDisponibles.map(p=>
                        `<tr>
                            <td>${p.proveedor}</td>
                            <td>${p.categoria}</td>
                            <td>${p.sede_nombre||p.sede_id}</td>
                            <td><button class="btn btn-sm btn-success" data-id="${p.id}">Evaluar</button></td>
                        </tr>`
                    ).join('');
                    // Bind botones
                    tbody.querySelectorAll('button[data-id]')?.forEach(btn=>{
                        btn.addEventListener('click', ()=>{
                            const id = parseInt(btn.getAttribute('data-id'));
                            this.abrirFormularioDesdePlantilla(id);
                        });
                    });
                }
                this.inicializarDataTable('tablaPlantillasConsejo');
            }
        } catch (e) { console.error('Error listando disponibles', e); }
    }

    async abrirFormularioDesdePlantilla(plantillaId) {
        // Buscar plantilla en memoria o pedir al backend
        let p = this.plantillasDisponibles.find(x=>x.id == plantillaId);
        if (!p) {
            try {
                const resp = await fetch(`../back/routes/web.php?action=obtener_plantilla_evaluacion&id=${plantillaId}`, { credentials: 'same-origin' });
                const res = await resp.json();
                if (res.success) p = res.plantilla; else { alert('No se pudo abrir la plantilla'); return; }
            } catch (e) { alert('Error de red'); return; }
        }
        // Poner valores bloqueados
        const evalId = document.getElementById('evaluacionId');
        if (evalId) evalId.value = p.id;
        const np = document.getElementById('nombreProveedor');
        const cp = document.getElementById('categoriaProveedor');
        if (np) { np.value = p.proveedor; np.setAttribute('readonly','readonly'); }
        if (cp) { cp.value = p.categoria; cp.setAttribute('readonly','readonly'); }
        // Labels dinámicas
        const labelsMap = {
            calidad: p.parametro1_label,
            precio: p.parametro2_label,
            tiempo: p.parametro3_label,
            atencion: p.parametro4_label,
            flexibilidad: p.parametro5_label,
            comunicacion: p.parametro6_label,
            cumplimiento: p.parametro7_label
        };
        const mapIds = {
            calidad: 'labelCalidad', precio: 'labelPrecio', tiempo:'labelTiempo', atencion:'labelAtencion',
            flexibilidad:'labelFlexibilidad', comunicacion:'labelComunicacion', cumplimiento:'labelCumplimiento'
        };
        Object.keys(labelsMap).forEach(k=>{
            const el = document.getElementById(mapIds[k]);
            if (el && labelsMap[k]) el.textContent = labelsMap[k];
        });
        // Mostrar formulario
        this.limpiarDisplaysCriterios();
        this.mostrarSeccion('nuevaEvaluacionSection');
        this.activarBoton(null);
        document.getElementById('observaciones')?.focus();
    }

    limpiarDisplaysCriterios() {
        this.criterios.forEach(criterio => {
            const radios = document.querySelectorAll(`input[name="${criterio}"]`);
            radios.forEach(r=>{ r.checked = false; });
            const display = document.getElementById(`${criterio}Display`);
            if (display) display.textContent='-';
        });
        this.calcularPromedioTotal();
    }
    
    /**
     * Cargar tabla de evaluaciones
     */
    cargarTablaEvaluaciones() {
        const tbody = document.getElementById('cuerpoTablaEvaluaciones');
        if (!tbody) return;
        
        tbody.innerHTML = '';
        
        if (this.evaluaciones.length === 0) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center">No hay evaluaciones registradas</td></tr>';
            return;
        }
        
        this.evaluaciones.forEach(evaluacion => {
            const fila = document.createElement('tr');
            const promedio = parseFloat(evaluacion.promedio || 0).toFixed(1);
            const badgeClass = this.getBadgeClass(promedio);
            // Render condicional del botón eliminar (oculto para consejo)
            const btnEliminar = this.perfil !== 'consejo'
                ? `<button class="btn btn-sm btn-outline-danger" onclick="window.calificarProveedoresManager.eliminarEvaluacion(${evaluacion.id || 0})"><i class=\"fas fa-trash\"></i></button>`
                : '';
            fila.innerHTML = `
                <td>${evaluacion.proveedor || 'Sin nombre'}</td>
                <td>${evaluacion.categoria || 'Sin categoría'}</td>
                <td><span class="badge ${badgeClass}">${promedio}/5.0</span></td>
                <td>${evaluacion.fecha_evaluacion || 'Sin fecha'}</td>
                <td>${evaluacion.evaluador || 'Sin evaluador'}</td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="window.calificarProveedoresManager.verDetalleEvaluacion(${evaluacion.id || 0})"><i class=\"fas fa-eye\"></i> Ver</button>
                    ${btnEliminar}
                </td>`;
            
            tbody.appendChild(fila);
        });
        
        // Inicializar DataTable
        this.inicializarDataTable('tablaEvaluaciones');
    }
    
    /**
     * Obtener clase de badge según promedio
     */
    getBadgeClass(promedio) {
        const valor = parseFloat(promedio);
        if (valor >= 4.5) return 'bg-success';
        if (valor >= 3.5) return 'bg-warning text-dark';
        return 'bg-danger';
    }
    
    /**
     * Cargar ranking de proveedores
     */
    async cargarRanking() {
        try {
            const response = await fetch('../back/routes/web.php?action=obtener_ranking_proveedores', {
                method: 'GET',
                credentials: 'same-origin'
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.mostrarTablaRanking(result.ranking || []);
                this.mostrarTopTres(result.ranking || []);
            }
            
        } catch (error) {
            console.error('Error al cargar ranking:', error);
        }
    }
    
    /**
     * Mostrar tabla de ranking
     */
    mostrarTablaRanking(ranking) {
        const tbody = document.getElementById('cuerpoTablaRanking');
        if (!tbody) return;
        
        tbody.innerHTML = '';
        
        if (ranking.length === 0) {
            tbody.innerHTML = '<tr><td colspan="5" class="text-center">No hay datos de ranking</td></tr>';
            return;
        }
        
        ranking.forEach((proveedor, index) => {
            const fila = document.createElement('tr');
            const posicion = index + 1;
            const promedio = parseFloat(proveedor.promedio || 0).toFixed(1);
            const badgeClass = this.getBadgeClass(promedio);
            
            // Agregar icono para top 3
            let iconoPosicion = '';
            if (posicion === 1) iconoPosicion = '<i class="fas fa-trophy text-warning"></i> ';
            else if (posicion === 2) iconoPosicion = '<i class="fas fa-medal text-secondary"></i> ';
            else if (posicion === 3) iconoPosicion = '<i class="fas fa-award text-warning"></i> ';
            
            fila.innerHTML = `
                <td>${iconoPosicion}${posicion}</td>
                <td>${proveedor.proveedor || 'Sin nombre'}</td>
                <td><span class="badge ${badgeClass}">${promedio}/5.0</span></td>
                <td>${proveedor.total_evaluaciones || 0}</td>
                <td>${proveedor.ultima_evaluacion || 'Sin fecha'}</td>
            `;
            
            tbody.appendChild(fila);
        });
    }
    
    /**
     * Mostrar top 3 proveedores
     */
    mostrarTopTres(ranking) {
        const container = document.getElementById('topTresProveedores');
        if (!container) return;
        
        container.innerHTML = '';
        
        const top3 = ranking.slice(0, 3);
        
        if (top3.length === 0) {
            container.innerHTML = '<p class="text-muted">No hay datos disponibles</p>';
            return;
        }
        
        top3.forEach((proveedor, index) => {
            const posicion = index + 1;
            const promedio = parseFloat(proveedor.promedio || 0).toFixed(1);
            const porcentaje = (promedio / 5) * 100;
            
            let iconClass = '';
            let colorClass = '';
            
            switch (posicion) {
                case 1:
                    iconClass = 'fas fa-trophy';
                    colorClass = 'text-warning';
                    break;
                case 2:
                    iconClass = 'fas fa-medal';
                    colorClass = 'text-secondary';
                    break;
                case 3:
                    iconClass = 'fas fa-award';
                    colorClass = 'text-danger';
                    break;
            }
            
            const elemento = document.createElement('div');
            elemento.className = 'mb-3 p-3 border rounded';
            elemento.innerHTML = `
                <div class="d-flex align-items-center mb-2">
                    <i class="${iconClass} ${colorClass} me-2"></i>
                    <strong>${proveedor.proveedor || 'Sin nombre'}</strong>
                </div>
                <div class="progress mb-2" style="height: 20px;">
                    <div class="progress-bar ${this.getBadgeClass(promedio).replace('bg-', 'bg-')}" 
                         role="progressbar" 
                         style="width: ${porcentaje}%" 
                         aria-valuenow="${porcentaje}" 
                         aria-valuemin="0" 
                         aria-valuemax="100">
                        ${promedio}/5.0
                    </div>
                </div>
                <small class="text-muted">${proveedor.total_evaluaciones || 0} evaluaciones</small>
            `;
            
            container.appendChild(elemento);
        });
    }
    
    /**
     * Cargar estadísticas y gráficos
     */
    async cargarEstadisticas() {
        try {
            const response = await fetch('../back/routes/web.php?action=obtener_estadisticas_proveedores', {
                method: 'GET',
                credentials: 'same-origin'
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.mostrarGraficoCategorias(result.categorias || {});
                this.mostrarGraficoRadar(result.promedios_criterios || {});
            }
            
        } catch (error) {
            console.error('Error al cargar estadísticas:', error);
        }
    }
    
    /**
     * Mostrar gráfico de categorías
     */
    mostrarGraficoCategorias(categorias) {
        const canvas = document.getElementById('graficoCategorias');
        if (!canvas) return;
        
        // Destruir gráfico anterior
        if (this.currentChart) {
            this.currentChart.destroy();
        }
        
        const labels = Object.keys(categorias);
        const datos = Object.values(categorias);
        const colores = [
            '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', 
            '#9966FF', '#FF9F40', '#FF6384'
        ];
        
        const ctx = canvas.getContext('2d');
        this.currentChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: datos,
                    backgroundColor: colores.slice(0, labels.length),
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }
    
    /**
     * Mostrar gráfico radar de criterios
     */
    mostrarGraficoRadar(promediosCriterios) {
        const canvas = document.getElementById('graficoRadar');
        if (!canvas) return;
        
        // Destruir gráfico anterior
        if (this.currentRadarChart) {
            this.currentRadarChart.destroy();
        }
        
        const labels = [
            'Calidad', 'Precio', 'Tiempo', 'Atención', 
            'Flexibilidad', 'Comunicación', 'Cumplimiento'
        ];
        
        const datos = this.criterios.map(criterio => 
            promediosCriterios[criterio] || 0
        );
        
        const ctx = canvas.getContext('2d');
        this.currentRadarChart = new Chart(ctx, {
            type: 'radar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Promedio General',
                    data: datos,
                    backgroundColor: 'rgba(54, 162, 235, 0.2)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 2,
                    pointBackgroundColor: 'rgba(54, 162, 235, 1)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        min: 0,
                        max: 5,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        position: 'top'
                    }
                }
            }
        });
    }
    
    // Nueva: radar en vivo durante la calificación
    renderRadarLive() {
        const canvas = document.getElementById('graficoRadarLive');
        if (!canvas) return;
        const labels = [
            document.getElementById('labelCalidad')?.textContent || 'Calidad',
            document.getElementById('labelPrecio')?.textContent || 'Precio',
            document.getElementById('labelTiempo')?.textContent || 'Tiempo',
            document.getElementById('labelAtencion')?.textContent || 'Atención',
            document.getElementById('labelFlexibilidad')?.textContent || 'Flexibilidad',
            document.getElementById('labelComunicacion')?.textContent || 'Comunicación',
            document.getElementById('labelCumplimiento')?.textContent || 'Cumplimiento'
        ];
        const datos = this.criterios.map(c => {
            const r = document.querySelector(`input[name="${c}"]:checked`);
            return r ? parseInt(r.value) : 0;
        });
        if (this.currentRadarLive) {
            this.currentRadarLive.data.labels = labels;
            this.currentRadarLive.data.datasets[0].data = datos;
            this.currentRadarLive.update();
            return;
        }
        const ctx = canvas.getContext('2d');
        this.currentRadarLive = new Chart(ctx, {
            type: 'radar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Tu evaluación',
                    data: datos,
                    backgroundColor: 'rgba(13, 110, 253, 0.2)',
                    borderColor: 'rgba(13, 110, 253, 1)',
                    borderWidth: 2,
                    pointBackgroundColor: 'rgba(13, 110, 253, 1)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { r: { min: 0, max: 5, ticks: { stepSize: 1 } } },
                plugins: { legend: { position: 'top' } }
            }
        });
    }

    /**
     * Ver detalle de evaluación
     */
    async verDetalleEvaluacion(evaluacionId) {
        try {
            const response = await fetch(`../back/routes/web.php?action=detalle_evaluacion_proveedor&id=${evaluacionId}`, {
                method: 'GET',
                credentials: 'same-origin'
            });
            const result = await response.json();
            if (result.success && result.evaluacion) {
                window.__detalleLabels = Array.isArray(result.labels) ? result.labels : null;
                this.mostrarModalDetalle(result.evaluacion);
            } else {
                alert('Error al cargar el detalle de la evaluación');
            }
        } catch (error) {
            console.error('Error al ver detalle:', error);
            alert('Error de conexión al cargar el detalle');
        }
    }
    
    /**
     * Mostrar modal con detalle de evaluación
     */
    mostrarModalDetalle(evaluacion) {
        const modal = document.getElementById('modalDetalleEvaluacion');
        const detalleDiv = document.getElementById('detalleEvaluacion');
        if (!modal || !detalleDiv) return;
        const promedio = parseFloat(evaluacion.promedio || 0).toFixed(1);
        const badgeClass = this.getBadgeClass(promedio);
        const criteriosLabels = (window.__detalleLabels && Array.isArray(window.__detalleLabels) && window.__detalleLabels.length === 7)
            ? window.__detalleLabels
            : ['Calidad','Precio','Tiempo','Atención','Flexibilidad','Comunicación','Cumplimiento'];
        const criteriosData = this.criterios.map(criterio => evaluacion[criterio] || 0);
        detalleDiv.innerHTML = `
            <div class="row">
                <div class="col-md-6">
                    <h6>Información del Proveedor</h6>
                    <p><strong>Nombre:</strong> ${evaluacion.proveedor || 'Sin nombre'}</p>
                    <p><strong>Categoría:</strong> ${evaluacion.categoria || 'Sin categoría'}</p>
                    <p><strong>Calificación Total:</strong> <span class="badge ${badgeClass}">${promedio}/5.0</span></p>
                    <p><strong>Fecha de Evaluación:</strong> ${evaluacion.fecha_evaluacion || 'Sin fecha'}</p>
                    <p><strong>Evaluado por:</strong> ${evaluacion.evaluador || 'Sin evaluador'}</p>
                </div>
                <div class="col-md-6">
                    <h6>Calificaciones por Criterio</h6>
                    <div class="list-group list-group-flush">
                        ${criteriosLabels.map((label, index) => `
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                ${label}
                                <span class="badge bg-primary">${criteriosData[index]}/5</span>
                            </div>
                        `).join('')}
                    </div>
                </div>
            </div>
            ${evaluacion.observaciones ? `
                <div class="row mt-3">
                    <div class="col-12">
                        <h6>Observaciones</h6>
                        <p class="text-muted">${evaluacion.observaciones}</p>
                    </div>
                </div>
            ` : ''}
            <div class="row mt-3">
                <div class="col-12">
                    <div class="card border-info">
                        <div class="card-header bg-info text-white"><h6 class="mb-0">Gráfica radial de la evaluación</h6></div>
                        <div class="card-body" style="height:320px;">
                            <canvas id="graficoRadarDetalle"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        `;
        const canvas = document.getElementById('graficoRadarDetalle');
        if (canvas) {
            if (this.currentRadarDetail) { this.currentRadarDetail.destroy(); this.currentRadarDetail = null; }
            const ctx = canvas.getContext('2d');
            this.currentRadarDetail = new Chart(ctx, {
                type: 'radar',
                data: { labels: criteriosLabels, datasets: [{ label: 'Calificación', data: criteriosData, backgroundColor: 'rgba(25,135,84,0.2)', borderColor: 'rgba(25,135,84,1)', pointBackgroundColor: 'rgba(25,135,84,1)' }] },
                options: { responsive: true, maintainAspectRatio: false, scales: { r: { min: 0, max: 5, ticks: { stepSize: 1 } } }, plugins: { legend: { display: false } } }
            });
        }
        const bsModal = new bootstrap.Modal(modal);
        bsModal.show();
    }
    
    /**
     * Eliminar evaluación
     */
    async eliminarEvaluacion(evaluacionId) {
        if (!confirm('¿Está seguro de que desea eliminar esta evaluación?')) {
            return;
        }
        
        try {
            const response = await fetch(`../back/routes/web.php?action=eliminar_evaluacion_proveedor&id=${evaluacionId}`, {
                method: 'DELETE',
                credentials: 'same-origin'
            });
            
            const result = await response.json();
            
            if (result.success) {
                alert('Evaluación eliminada exitosamente');
                this.cargarEvaluaciones();
                this.cargarTablaEvaluaciones();
            } else {
                alert(result.error || 'Error al eliminar la evaluación');
            }
            
        } catch (error) {
            console.error('Error al eliminar evaluación:', error);
            alert('Error de conexión al eliminar la evaluación');
        }
    }
    
    /**
     * Inicializar DataTable
     */
    inicializarDataTable(tablaId) {
        if (typeof $ !== 'undefined' && $.fn.DataTable) {
            // Destruir DataTable anterior si existe
            if (this.currentTable) {
                this.currentTable.destroy();
            }
            
            // Inicializar nuevo DataTable
            this.currentTable = $(`#${tablaId}`).DataTable({
                language: {
                    url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json'
                },
                responsive: true,
                pageLength: 10,
                order: [] // no ordenar por default, tablas difieren
            });
        }
    }
    
    /**
     * Limpiar gráficos
     */
    limpiarGraficos() {
        if (this.currentChart) {
            this.currentChart.destroy();
            this.currentChart = null;
        }
        
        if (this.currentRadarChart) {
            this.currentRadarChart.destroy();
            this.currentRadarChart = null;
        }
        
        if (this.currentRadarDetail) { this.currentRadarDetail.destroy(); this.currentRadarDetail = null; }
        if (this.currentRadarLive) { this.currentRadarLive.destroy(); this.currentRadarLive = null; }
        
        if (this.currentTable) {
            this.currentTable.destroy();
            this.currentTable = null;
        }
    }
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM cargado, inicializando Calificar Proveedores...');
    
    // Crear instancia global del gestor
    window.calificarProveedoresManager = new CalificarProveedoresManager();
});

// Limpiar al salir de la página
window.addEventListener('beforeunload', function() {
    if (window.calificarProveedoresManager) {
        window.calificarProveedoresManager.limpiarGraficos();
    }
});
