<!DOCTYPE html>
<html lang="es">
<?php include '../components/head.php'; ?>
<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<!-- DataTables CSS -->
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
<style>
  .fila-roja { background-color: #ffebee !important; }
  .fila-amarilla { background-color: #fff3e0 !important; }
  .fila-verde { background-color: #e8f5e8 !important; }
  
  /* Estilos para el filtro activo */
  #filtroEstado.border-primary {
    border-width: 2px !important;
    box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
  }
  
  /* Mejorar apariencia del botón limpiar */
  #btnLimpiarFiltros {
    transition: all 0.2s ease;
  }
  
  #btnLimpiarFiltros:hover {
    background-color: #0ea5e9;
    border-color: #0ea5e9;
    color: white;
  }
  
  /* Estilo para filas de estado específico */
  tr:has(td:contains("Iniciada")) {
    font-weight: 500;
    background-color: #d1ecf1 !important;
  }
  
  tr:has(td:contains("Finalizada")) {
    background-color: #d4edda !important;
  }
</style>
<body class="bg-light">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <button class="btn btn-outline-secondary" id="btnAtras" onclick="window.location.href='dashboard.php'"><svg class="svg-inline--fa fa-arrow-left" aria-hidden="true" focusable="false" data-prefix="fas" data-icon="arrow-left" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" data-fa-i2svg=""><path fill="currentColor" d="M9.4 233.4c-12.5 12.5-12.5 32.8 0 45.3l160 160c12.5 12.5 32.8 12.5 45.3 0s12.5-32.8 0-45.3L109.2 288 416 288c17.7 0 32-14.3 32-32s-14.3-32-32-32l-306.7 0L214.6 118.6c12.5-12.5 12.5-32.8 0-45.3s-32.8-12.5-45.3 0l-160 160z"></path></svg><!-- <i class="fas fa-arrow-left"></i> Font Awesome fontawesome.com --> Atrás</button>
            <h3 class="mb-0">Monitorear Tareas</h3>
        </div>
        <form class="row g-3 align-items-end mb-4">
            <div class="col-md-5">
                <label class="form-label">Empleado</label>
                <select class="form-select" id="selectEmpleadoMonitorear">
                    <option value="">Seleccione empleado</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Filtrar por Estado</label>
                <select class="form-select" id="filtroEstado">
                    <option value="">Todos los estados</option>
                    <option value="Iniciada">Solo Iniciadas</option>
                    <option value="Asignado">Solo Asignadas</option>
                    <option value="Finalizada">Solo Finalizadas</option>
                </select>
            </div>
            <div class="col-md-2 d-grid">
                <button type="button" class="btn btn-primary" id="btnBuscarMonitorear">
                    <span id="btnText">Buscar</span>
                    <span id="btnLoader" class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
                </button>
            </div>
            <div class="col-md-2 d-grid">
                <button type="button" class="btn btn-outline-info" id="btnLimpiarFiltros">
                    <i class="fas fa-eraser"></i> Limpiar
                </button>
            </div>
        </form>
        
        <!-- Información de filtros activos -->
        <div id="infoFiltros" class="alert alert-info d-none" role="alert">
            <i class="fas fa-filter"></i>
            <span id="textoFiltro"></span>
            <button type="button" class="btn-close btn-sm ms-2" onclick="document.getElementById('btnLimpiarFiltros').click()" aria-label="Quitar filtro"></button>
        </div>
        
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle bg-white" id="tablaMonitorear">
                <thead class="table-light">
                    <tr>
                        <th>Gestión</th>
                        <th>Dependencia</th>
                        <th>Contenido</th>
                        <th>Estado</th>
                        <th>Tiempo restante</th>
                        <th>Observaciones</th>
                        <th>Documento</th>
                        <th>Revisar</th>
                        <th>Verificar</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- JS llenará las filas -->
                </tbody>
            </table>
        </div>

        <!-- Modal para ver observaciones -->
        <div class="modal fade" id="modalObservaciones" tabindex="-1" aria-labelledby="modalObservacionesLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalObservacionesLabel">Observaciones de la Tarea</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div id="contenidoObservaciones">
                            <!-- Las observaciones se cargarán aquí -->
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal para confirmar eliminación de tarea -->
        <div class="modal fade" id="modalEliminarTarea" tabindex="-1" aria-labelledby="modalEliminarTareaLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalEliminarTareaLabel">Confirmar Eliminación</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <p>¿Está seguro de que desea eliminar esta tarea asignada?</p>
                        <p><strong>Esta acción no se puede deshacer.</strong></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="button" class="btn btn-danger" id="btnConfirmarEliminar">Eliminar Tarea</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Select2 JS -->
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/monitorear.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>


</body></html>