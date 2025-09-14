<!DOCTYPE html>
<html lang="es">
<?php include '../components/head.php'; ?>
<link rel="stylesheet" href="../css/gestion-tareas.css">
<body class="bg-light">
    <div class="container py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <button class="btn btn-outline-secondary" id="btnAtras" onclick="window.location.href='dashboard.php'"><i class="fas fa-arrow-left"></i> Atrás</button>
            <h3 class="mb-0">Gestión de Tareas</h3>
            <button class="btn btn-success" id="btnNuevaTarea"><i class="fas fa-plus"></i> Nueva tarea</button>
        </div>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle bg-white" id="tablaTareas">
                <thead class="table-light">
                    <tr>
                        <th>Gestión</th>
                        <th>Dependencia</th>
                        <th>Descripción</th>
                        <th>Periodo</th>
                        <th>Estado</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- JS llenará las filas -->
                </tbody>
            </table>
        </div>
    </div>
    <!-- Modal Nueva/Editar Tarea -->
    <div class="modal fade" id="modalTarea" tabindex="-1" aria-labelledby="modalTareaLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="modalTareaLabel">Nueva Tarea</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
          </div>
          <div class="modal-body">
            <form id="formTarea">
              <div class="mb-3">
                <label class="form-label">Gestión</label>
                <select class="form-select" name="gestion" required>
                    <option value="administrativa">Gestión administrativa</option>
                    <option value="operativa">Gestión operativa</option>
                    <option value="contable">Gestión contable</option>
                    <option value="convivencia">Gestión convivencia</option>
                    <option value="sst">Gestión sst</option>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">Dependencia</label>
                <select class="form-select" name="dependencia" required></select>
              </div>
              <div class="mb-3">
                <label class="form-label">AZ/Libro</label>
                <input type="text" class="form-control" name="az" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Contenido</label>
                <input type="text" class="form-control" name="contenido" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Tipo</label>
                <input type="text" class="form-control" name="tipo" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Descripción de la actividad</label>
                <textarea class="form-control" name="descripcion" required></textarea>
              </div>
              <div class="mb-3">
                <label class="form-label">Periodo</label>
                <select class="form-select" name="periodo" required>
                  <option value="">Seleccione un periodo</option>
                  <option value="diario">Diario</option>
                  <option value="semanal">Semanal</option>
                  <option value="quincenal">Quincenal</option>
                  <option value="mensual">Mensual</option>
                  <option value="bimestral">Bimestral</option>
                  <option value="trimestral">Trimestral</option>
                  <option value="cuatrimestral">Cuatrimestral</option>
                  <option value="semestral">Semestral</option>
                  <option value="anual">Anual</option>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">Estado</label>
                <select class="form-select" name="estado" required>
                  <option value="Activo">Activo</option>
                  <option value="Inactivo">Inactivo</option>
                </select>
              </div>
              <div class="text-end">
                <button type="submit" class="btn btn-primary">Guardar</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
    <!-- DataTables CSS -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
    
    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
    <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
    <script src="../js/gestion-tareas.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>


</body></html>