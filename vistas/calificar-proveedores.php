<?php
session_start();

// Verificar login
if (!isset($_SESSION['usuario_id'])) {
    header('Location: ../index.php');
    exit;
}

$perfil_usuario = $_SESSION['usuario_perfil'] ?? '';

// Permitir admin y consejo acceder a esta vista; otros al dashboard
if (!in_array($perfil_usuario, ['admin','consejo'])) {
    header('Location: dashboard.php');
    exit;
}

include '../components/head.php';
include '../components/header.php';
?>

<div class="container-fluid py-4">
    <div class="mb-3">
        <button class="btn btn-outline-secondary" onclick="window.location.href='dashboard.php'">
            <i class="fas fa-arrow-left"></i> Atrás
        </button>
    </div>
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-star"></i> Calificar Proveedores
                    </h4>
                    <p class="mb-0 text-light">Sistema de evaluación de proveedores</p>
                </div>
                <div class="card-body">
                    
                    <!-- Selector de Acciones -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="d-flex gap-2 flex-wrap">
                                <?php if ($perfil_usuario === 'admin'): ?>
                                    <button type="button" class="btn bg-yellow-soft text-dark" id="btnNuevaPlantilla">
                                        <i class="fas fa-file-circle-plus"></i> Nueva Plantilla
                                    </button>
                                    <button type="button" class="btn bg-yellow-soft text-dark" id="btnVerPlantillasAdmin">
                                        <i class="fas fa-list"></i> Plantillas
                                    </button>
                                <?php endif; ?>
                                <?php if ($perfil_usuario === 'consejo'): ?>
                                    <button type="button" class="btn bg-yellow-soft text-dark" id="btnListarDisponibles">
                                        <i class="fas fa-list-check"></i> Evaluaciones Disponibles
                                    </button>
                                <?php endif; ?>
                                <button type="button" class="btn bg-yellow-soft text-dark" id="btnVerEvaluaciones">
                                    <i class="fas fa-database"></i> Calificaciones Registradas
                                </button>
                                <?php if ($perfil_usuario !== 'consejo'): ?>
                                    <button type="button" class="btn bg-yellow-soft text-dark" id="btnRankingProveedores">
                                        <i class="fas fa-trophy"></i> Ranking
                                    </button>
                                    <button type="button" class="btn bg-yellow-soft text-dark" id="btnEstadisticas">
                                        <i class="fas fa-chart-line"></i> Estadísticas
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- ADMIN: Crear Plantilla -->
                    <?php if ($perfil_usuario === 'admin'): ?>
                    <div id="nuevaPlantillaSection" style="display:none;">
                        <div class="card border-primary">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">Nueva Plantilla de Evaluación</h5>
                            </div>
                            <div class="card-body">
                                <form id="formNuevaPlantilla">
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Proveedor <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="plantillaProveedor" required>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Categoría <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="plantillaCategoria" required>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Sede <span class="text-danger">*</span></label>
                                            <select class="form-select" id="plantillaSede" required></select>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <?php 
                                            $defaultLabels = [
                                                'Calidad del Producto/Servicio',
                                                'Competitividad en Precios',
                                                'Cumplimiento en Tiempos de Entrega',
                                                'Atención al Cliente',
                                                'Flexibilidad y Adaptabilidad',
                                                'Comunicación y Coordinación',
                                                'Cumplimiento Contractual'
                                            ];
                                            for($i=1;$i<=7;$i++): 
                                        ?>
                                            <div class="col-md-6 mb-3">
                                                <label class="form-label">Etiqueta criterio <?php echo $i; ?></label>
                                                <input type="text" class="form-control" id="label<?php echo $i; ?>" value="<?php echo htmlspecialchars($defaultLabels[$i-1], ENT_QUOTES); ?>">
                                            </div>
                                        <?php endfor; ?>
                                    </div>
                                    <div class="d-flex justify-content-end gap-2">
                                        <button type="button" class="btn btn-secondary" id="btnCancelarPlantilla">Cancelar</button>
                                        <button type="submit" class="btn btn-primary">Guardar Plantilla</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                    <div id="plantillasAdminSection" style="display:none;">
                        <div class="card border-secondary">
                            <div class="card-header bg-secondary text-white"><h5 class="mb-0">Plantillas</h5></div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped" id="tablaPlantillasAdmin">
                                        <thead class="table-dark"><tr><th>ID</th><th>Proveedor</th><th>Categoría</th><th>Sede</th><th>Creada</th></tr></thead>
                                        <tbody id="tbodyPlantillasAdmin"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- CONSEJO: Listado de Plantillas Disponibles -->
                    <?php if ($perfil_usuario === 'consejo'): ?>
                    <div id="plantillasDisponiblesSection" style="display:none;">
                        <div class="card border-success">
                            <div class="card-header bg-success text-white"><h5 class="mb-0">Evaluaciones Disponibles</h5></div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped" id="tablaPlantillasConsejo">
                                        <thead class="table-dark"><tr><th>Proveedor</th><th>Categoría</th><th>Sede</th><th>Acciones</th></tr></thead>
                                        <tbody id="tbodyPlantillasConsejo"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Sección: Nueva Evaluación (libre) -->
                    <div id="nuevaEvaluacionSection" style="display: none;">
                        <div class="card border-success">
                            <div class="card-header bg-success text-white">
                                <h5 class="mb-0">Nueva Evaluación de Proveedor</h5>
                            </div>
                            <div class="card-body">
                                <form id="formNuevaEvaluacion">
                                    <input type="hidden" id="evaluacionId" value="">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="nombreProveedor" class="form-label">Nombre del Proveedor <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="nombreProveedor" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="categoriaProveedor" class="form-label">Categoría <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" id="categoriaProveedor" required>
                                        </div>
                                    </div>

                                    <div class="row mb-4">
                                        <div class="col-12">
                                            <h6 class="border-bottom pb-2">Criterios de Evaluación</h6>
                                            <p class="text-muted small">Califique cada criterio del 1 al 5 (1 = Muy malo, 2 = Malo, 3 = Regular, 4 = Bueno, 5 = Excelente)</p>
                                        </div>
                                    </div>

                                    <!-- Criterios de Evaluación -->
                                    <div class="row">
                                        <div class="col-md-6">
                                            <!-- Criterio 1: Calidad -->
                                            <div class="mb-3">
                                                <label class="form-label" id="labelCalidad">1. Calidad del Producto/Servicio</label>
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="rating-group">
                                                        <input type="radio" name="calidad" value="1" id="calidad1" required>
                                                        <label for="calidad1">1</label>
                                                        <input type="radio" name="calidad" value="2" id="calidad2">
                                                        <label for="calidad2">2</label>
                                                        <input type="radio" name="calidad" value="3" id="calidad3">
                                                        <label for="calidad3">3</label>
                                                        <input type="radio" name="calidad" value="4" id="calidad4">
                                                        <label for="calidad4">4</label>
                                                        <input type="radio" name="calidad" value="5" id="calidad5">
                                                        <label for="calidad5">5</label>
                                                    </div>
                                                    <span class="rating-display fw-bold text-primary" id="calidadDisplay">-</span>
                                                </div>
                                            </div>

                                            <!-- Criterio 2: Precio -->
                                            <div class="mb-3">
                                                <label class="form-label" id="labelPrecio">2. Competitividad en Precios</label>
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="rating-group">
                                                        <input type="radio" name="precio" value="1" id="precio1" required>
                                                        <label for="precio1">1</label>
                                                        <input type="radio" name="precio" value="2" id="precio2">
                                                        <label for="precio2">2</label>
                                                        <input type="radio" name="precio" value="3" id="precio3">
                                                        <label for="precio3">3</label>
                                                        <input type="radio" name="precio" value="4" id="precio4">
                                                        <label for="precio4">4</label>
                                                        <input type="radio" name="precio" value="5" id="precio5">
                                                        <label for="precio5">5</label>
                                                    </div>
                                                    <span class="rating-display fw-bold text-primary" id="precioDisplay">-</span>
                                                </div>
                                            </div>

                                            <!-- Criterio 3: Tiempo de Entrega -->
                                            <div class="mb-3">
                                                <label class="form-label" id="labelTiempo">3. Cumplimiento en Tiempos de Entrega</label>
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="rating-group">
                                                        <input type="radio" name="tiempo" value="1" id="tiempo1" required>
                                                        <label for="tiempo1">1</label>
                                                        <input type="radio" name="tiempo" value="2" id="tiempo2">
                                                        <label for="tiempo2">2</label>
                                                        <input type="radio" name="tiempo" value="3" id="tiempo3">
                                                        <label for="tiempo3">3</label>
                                                        <input type="radio" name="tiempo" value="4" id="tiempo4">
                                                        <label for="tiempo4">4</label>
                                                        <input type="radio" name="tiempo" value="5" id="tiempo5">
                                                        <label for="tiempo5">5</label>
                                                    </div>
                                                    <span class="rating-display fw-bold text-primary" id="tiempoDisplay">-</span>
                                                </div>
                                            </div>

                                            <!-- Criterio 4: Atención al Cliente -->
                                            <div class="mb-3">
                                                <label class="form-label" id="labelAtencion">4. Atención al Cliente</label>
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="rating-group">
                                                        <input type="radio" name="atencion" value="1" id="atencion1" required>
                                                        <label for="atencion1">1</label>
                                                        <input type="radio" name="atencion" value="2" id="atencion2">
                                                        <label for="atencion2">2</label>
                                                        <input type="radio" name="atencion" value="3" id="atencion3">
                                                        <label for="atencion3">3</label>
                                                        <input type="radio" name="atencion" value="4" id="atencion4">
                                                        <label for="atencion4">4</label>
                                                        <input type="radio" name="atencion" value="5" id="atencion5">
                                                        <label for="atencion5">5</label>
                                                    </div>
                                                    <span class="rating-display fw-bold text-primary" id="atencionDisplay">-</span>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <!-- Criterio 5: Flexibilidad -->
                                            <div class="mb-3">
                                                <label class="form-label" id="labelFlexibilidad">5. Flexibilidad y Adaptabilidad</label>
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="rating-group">
                                                        <input type="radio" name="flexibilidad" value="1" id="flexibilidad1" required>
                                                        <label for="flexibilidad1">1</label>
                                                        <input type="radio" name="flexibilidad" value="2" id="flexibilidad2">
                                                        <label for="flexibilidad2">2</label>
                                                        <input type="radio" name="flexibilidad" value="3" id="flexibilidad3">
                                                        <label for="flexibilidad3">3</label>
                                                        <input type="radio" name="flexibilidad" value="4" id="flexibilidad4">
                                                        <label for="flexibilidad4">4</label>
                                                        <input type="radio" name="flexibilidad" value="5" id="flexibilidad5">
                                                        <label for="flexibilidad5">5</label>
                                                    </div>
                                                    <span class="rating-display fw-bold text-primary" id="flexibilidadDisplay">-</span>
                                                </div>
                                            </div>

                                            <!-- Criterio 6: Comunicación -->
                                            <div class="mb-3">
                                                <label class="form-label" id="labelComunicacion">6. Comunicación y Coordinación</label>
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="rating-group">
                                                        <input type="radio" name="comunicacion" value="1" id="comunicacion1" required>
                                                        <label for="comunicacion1">1</label>
                                                        <input type="radio" name="comunicacion" value="2" id="comunicacion2">
                                                        <label for="comunicacion2">2</label>
                                                        <input type="radio" name="comunicacion" value="3" id="comunicacion3">
                                                        <label for="comunicacion3">3</label>
                                                        <input type="radio" name="comunicacion" value="4" id="comunicacion4">
                                                        <label for="comunicacion4">4</label>
                                                        <input type="radio" name="comunicacion" value="5" id="comunicacion5">
                                                        <label for="comunicacion5">5</label>
                                                    </div>
                                                    <span class="rating-display fw-bold text-primary" id="comunicacionDisplay">-</span>
                                                </div>
                                            </div>

                                            <!-- Criterio 7: Cumplimiento Contractual -->
                                            <div class="mb-3">
                                                <label class="form-label" id="labelCumplimiento">7. Cumplimiento Contractual</label>
                                                <div class="d-flex align-items-center gap-3">
                                                    <div class="rating-group">
                                                        <input type="radio" name="cumplimiento" value="1" id="cumplimiento1" required>
                                                        <label for="cumplimiento1">1</label>
                                                        <input type="radio" name="cumplimiento" value="2" id="cumplimiento2">
                                                        <label for="cumplimiento2">2</label>
                                                        <input type="radio" name="cumplimiento" value="3" id="cumplimiento3">
                                                        <label for="cumplimiento3">3</label>
                                                        <input type="radio" name="cumplimiento" value="4" id="cumplimiento4">
                                                        <label for="cumplimiento4">4</label>
                                                        <input type="radio" name="cumplimiento" value="5" id="cumplimiento5">
                                                        <label for="cumplimiento5">5</label>
                                                    </div>
                                                    <span class="rating-display fw-bold text-primary" id="cumplimientoDisplay">-</span>
                                                </div>
                                            </div>

                                            <!-- Calificación Total -->
                                            <div class="mt-4 p-3 bg-light rounded">
                                                <h6>Calificación Total</h6>
                                                <div class="d-flex align-items-center gap-3">
                                                    <span class="h4 mb-0" id="promedioTotal">0.0</span>
                                                    <span>/5.0</span>
                                                    <div class="progress flex-grow-1" style="height: 20px;">
                                                        <div class="progress-bar bg-success" id="barraProgreso" role="progressbar" style="width: 0%" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"></div>
                                                    </div>
                                                </div>
                                                <small class="text-muted" id="clasificacionTexto">Sin clasificar</small>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Observaciones -->
                                    <div class="row mt-4">
                                        <div class="col-12">
                                            <label for="observaciones" class="form-label">Observaciones Adicionales</label>
                                            <textarea class="form-control" id="observaciones" rows="3" placeholder="Comentarios adicionales sobre la evaluación..."></textarea>
                                        </div>
                                    </div>

                                    <!-- Gráfica en tiempo real -->
                                    <div class="row mt-4">
                                        <div class="col-12">
                                            <div class="card border-info">
                                                <div class="card-header bg-info text-white">
                                                    <h6 class="mb-0">Gráfica radial en tiempo real</h6>
                                                </div>
                                                <div class="card-body" style="height: 320px;">
                                                    <canvas id="graficoRadarLive" width="400" height="280"></canvas>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Botones -->
                                    <div class="row mt-4">
                                        <div class="col-12 d-flex gap-2 justify-content-end">
                                            <button type="button" class="btn btn-secondary" id="btnCancelarEvaluacion">
                                                <i class="fas fa-times"></i> Cancelar
                                            </button>
                                            <button type="submit" class="btn btn-success">
                                                <i class="fas fa-save"></i> Guardar Evaluación
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Sección: Ver Evaluaciones -->
                    <div id="verEvaluacionesSection" style="display: none;">
                        <div class="card border-info">
                            <div class="card-header bg-info text-white">
                                <h5 class="mb-0">Evaluaciones Registradas</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped table-hover" id="tablaEvaluaciones">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>Proveedor</th>
                                                <th>Categoría</th>
                                                <th>Calificación</th>
                                                <th>Fecha Evaluación</th>
                                                <th>Evaluador</th>
                                                <th>Acciones</th>
                                            </tr>
                                        </thead>
                                        <tbody id="cuerpoTablaEvaluaciones">
                                            <!-- Se llena con JavaScript -->
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sección: Ranking de Proveedores -->
                    <div id="rankingProveedoresSection" style="display: none;">
                        <div class="card border-warning">
                            <div class="card-header bg-warning text-dark">
                                <h5 class="mb-0">Ranking de Proveedores</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-8">
                                        <div class="table-responsive">
                                            <table class="table table-striped table-hover">
                                                <thead class="table-dark">
                                                    <tr>
                                                        <th>Posición</th>
                                                        <th>Proveedor</th>
                                                        <th>Promedio</th>
                                                        <th>Evaluaciones</th>
                                                        <th>Última Evaluación</th>
                                                    </tr>
                                                </thead>
                                                <tbody id="cuerpoTablaRanking">
                                                    <!-- Se llena con JavaScript -->
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <div class="col-lg-4">
                                        <div class="card bg-light">
                                            <div class="card-header">
                                                <h6 class="mb-0">Top 3 Proveedores</h6>
                                            </div>
                                            <div class="card-body">
                                                <div id="topTresProveedores">
                                                    <!-- Se llena con JavaScript -->
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sección: Estadísticas -->
                    <div id="estadisticasSection" style="display: none;">
                        <div class="card border-primary">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0">Estadísticas y Gráficos</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-lg-6 mb-4">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Distribución por Categorías</h6>
                                            </div>
                                            <div class="card-body">
                                                <canvas id="graficoCategorias" width="400" height="300"></canvas>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-lg-6 mb-4">
                                        <div class="card">
                                            <div class="card-header">
                                                <h6 class="mb-0">Promedio por Criterios</h6>
                                            </div>
                                            <div class="card-body">
                                                <canvas id="graficoRadar" width="400" height="300"></canvas>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal para Ver Detalle de Evaluación -->
<div class="modal fade" id="modalDetalleEvaluacion" tabindex="-1" aria-labelledby="modalDetalleEvaluacionLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalDetalleEvaluacionLabel">Detalle de Evaluación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body" id="detalleEvaluacion">
                <!-- Se llena con JavaScript -->
                <div class="mt-3">
                    <div class="card">
                        <div class="card-header">
                            <h6 class="mb-0">Gráfica radial de la evaluación</h6>
                        </div>
                        <div class="card-body" style="height:300px;">
                            <canvas id="graficoRadarDetalle" width="400" height="260"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- jQuery (required for DataTables) -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<!-- Bootstrap JavaScript Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- DataTables CSS and JS -->
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css">
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/dataTables.bootstrap5.min.js"></script>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Custom CSS para los ratings -->
<style>
.rating-group {
    display: flex;
    gap: 8px;
}

.rating-group input[type="radio"] {
    appearance: none;
    width: 30px;
    height: 30px;
    border: 2px solid #ddd;
    border-radius: 50%;
    cursor: pointer;
    transition: all 0.2s;
}

.rating-group input[type="radio"]:checked {
    background-color: #0d6efd;
    border-color: #0d6efd;
}

.rating-group input[type="radio"]:hover {
    border-color: #0d6efd;
    transform: scale(1.1);
}

.rating-group label {
    position: absolute;
    font-size: 12px;
    font-weight: bold;
    color: #666;
    margin-top: 8px;
    margin-left: -15px;
    text-align: center;
    width: 30px;
    pointer-events: none;
}

.rating-group input[type="radio"]:checked + label {
    color: white;
}

.rating-display {
    font-size: 18px;
    min-width: 30px;
    text-align: center;
}

.bg-yellow-soft {
    background-color: #fff3cd !important;
}
</style>

<!-- Custom JavaScript -->
<script>
    // Exponer perfil de sesión a JS
    window.__PERFIL__ = '<?php echo htmlspecialchars($perfil_usuario, ENT_QUOTES); ?>';
    // Al cargar, mostrar sección correspondiente por rol
    document.addEventListener('DOMContentLoaded', function(){
        if (window.__PERFIL__ === 'admin') {
                document.getElementById('btnVerPlantillasAdmin')?.click();
        } else if (window.__PERFIL__ === 'consejo') {
                document.getElementById('btnListarDisponibles')?.click();
        }
    });
</script>
<script src="../js/calificar-proveedores.js"></script>

<?php include '../components/footer.php'; ?>

</body></html>
