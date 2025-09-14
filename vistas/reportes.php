<!DOCTYPE html>
<html lang="es">
<?php include '../components/head.php'; ?>
<body class="bg-light">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <button class="btn btn-outline-secondary" id="btnAtras" onclick="window.location.href='dashboard.php'"><i class="fas fa-arrow-left" ></i> Atrás</button>
            <h3 class="mb-0">Reportes</h3>
        </div>
        <div class="d-flex flex-wrap gap-3 justify-content-center mb-5">
            <button class="btn bg-yellow-soft text-dark fw-bold px-4 py-2" id="btnReporteEmpleado">Reporte por empleado</button>
            <button class="btn bg-yellow-soft text-dark fw-bold px-4 py-2" id="btnReporteGeneral">Reporte General</button>
            <button class="btn bg-yellow-soft text-dark fw-bold px-4 py-2" id="btnReporteFecha">Reporte por fecha / estado</button>
        </div>
        <div id="reporteEmpleadoSection" style="display:none;">
            <form class="row g-3 align-items-end mb-4">
                <div class="col-md-4">
                    <label class="form-label">Empleado</label>
                    <select class="form-select" id="selectEmpleado">
                        <option value="">Seleccione empleado</option>
                    <option value="Ana Torres">Ana Torres</option><option value="Carlos Pérez">Carlos Pérez</option><option value="María Gómez">María Gómez</option><option value="Juan Rodríguez">Juan Rodríguez</option><option value="Laura Sánchez">Laura Sánchez</option><option value="Pedro Ramírez">Pedro Ramírez</option><option value="Sofía Herrera">Sofía Herrera</option><option value="Miguel Castro">Miguel Castro</option></select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Fecha inicio</label>
                    <input type="date" class="form-control" id="fechaInicio">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Fecha fin</label>
                    <input type="date" class="form-control" id="fechaFin">
                </div>
                <div class="col-md-2 d-grid">
                    <button type="button" class="btn btn-primary" id="btnBuscarReporte">Buscar</button>
                </div>
            </form>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-hover align-middle bg-white" id="tablaActividades">
                    <thead class="table-light">
                        <tr>
                            <th>Gestión</th>
                            <th>Dependencia</th>
                            <th>Contenido</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- JS llenará las filas -->
                    </tbody>
                </table>
            </div>
            <div class="mb-5" style="height: 300px;">
                <canvas id="graficoEstados"></canvas>
            </div>
        </div>

        <!-- Reporte General -->
        <div id="reporteGeneralSection" style="display:none;">
            <form class="row g-3 align-items-end mb-4">
                <div class="col-md-4">
                    <label class="form-label">Fecha inicio</label>
                    <input type="date" class="form-control" id="fechaInicioGeneral">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Fecha fin</label>
                    <input type="date" class="form-control" id="fechaFinGeneral">
                </div>
                <div class="col-md-4 d-grid">
                    <button type="button" class="btn btn-primary" id="btnBuscarReporteGeneral">Buscar</button>
                </div>
            </form>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-hover align-middle bg-white" id="tablaActividadesGeneral">
                    <thead class="table-light">
                        <tr>
                            <th>Empleado</th>
                            <th>Gestión</th>
                            <th>Dependencia</th>
                            <th>Contenido</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- JS llenará las filas -->
                    </tbody>
                </table>
            </div>
            <div class="mb-5" style="height: 300px;">
                <canvas id="graficoGeneral"></canvas>
            </div>
        </div>

        <!-- Reporte por Fecha/Estado -->
        <div id="reporteFechaSection" style="display:none;">
            <form class="row g-3 align-items-end mb-4">
                <div class="col-md-3">
                    <label class="form-label">Fecha inicio</label>
                    <input type="date" class="form-control" id="fechaInicioFecha">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Fecha fin</label>
                    <input type="date" class="form-control" id="fechaFinFecha">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Estado</label>
                    <select class="form-select" id="estadoFecha">
                        <option value="">Todos</option>
                        <option value="Asignado">Asignado</option>
                        <option value="Iniciada">Iniciada</option>
                        <option value="Finalizada">Finalizada</option>
                    </select>
                </div>
                <div class="col-md-3 d-grid">
                    <button type="button" class="btn btn-primary" id="btnBuscarReporteFecha">Buscar</button>
                </div>
            </form>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-hover align-middle bg-white" id="tablaActividadesFecha">
                    <thead class="table-light">
                        <tr>
                            <th>Empleado</th>
                            <th>Gestión</th>
                            <th>Dependencia</th>
                            <th>Contenido</th>
                            <th>Estado</th>
                            <th>Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- JS llenará las filas -->
                    </tbody>
                </table>
            </div>
            <div class="mb-5" style="height: 300px;">
                <canvas id="graficoFecha"></canvas>
            </div>
        </div>
    </div>
    <!-- Modal ver actividad -->
    <div class="modal fade" id="modalVerActividad" tabindex="-1" aria-labelledby="modalVerActividadLabel" aria-hidden="true">
      <div class="modal-dialog modal-lg">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="modalVerActividadLabel">Detalle de la Actividad</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
          </div>
          <div class="modal-body" id="detalleActividad">
            <!-- JS llenará el detalle -->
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
    
    <!-- DataTables Buttons for Export -->
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.bootstrap5.min.css">
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chartjs-adapter-date-fns"></script>
    
    <!-- Custom JavaScript -->
    <script src="../js/reportes.js"></script>

</body></html>