<!DOCTYPE html>
<html lang="es">
<?php include '../components/head.php'; ?>
<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
<body class="bg-light">
  <div class="container py-5">
    <?php include '../components/header.php'; ?>
    <div class="d-flex justify-content-between align-items-center mb-4">
      <button class="btn btn-outline-secondary" id="btnAtras" onclick="window.location.href='dashboard.php'"><svg class="svg-inline--fa fa-arrow-left" aria-hidden="true" focusable="false" data-prefix="fas" data-icon="arrow-left" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 448 512" data-fa-i2svg=""><path fill="currentColor" d="M9.4 233.4c-12.5 12.5-12.5 32.8 0 45.3l160 160c12.5 12.5 32.8 12.5 45.3 0s12.5-32.8 0-45.3L109.2 288 416 288c17.7 0 32-14.3 32-32s-14.3-32-32-32l-306.7 0L214.6 118.6c12.5-12.5 12.5-32.8 0-45.3s-32.8-12.5-45.3 0l-160 160z"></path></svg><!-- <i class="fas fa-arrow-left"></i> Font Awesome fontawesome.com --> Atrás</button>
      <h3 class="mb-0">Asignar Tareas</h3>
      <div></div>
    </div>
    <form id="formAsignarTarea">
      <div class="row g-3 mb-3">
        <div class="col-md-6">
          <label class="form-label">Seleccione empleado</label>
          <select class="form-select" id="selectEmpleado" required="">
            <option value="">Seleccione un empleado</option>
            <option value="todos">👥 TODOS LOS EMPLEADOS</option>
          </select>
        </div>
        <div class="col-md-6">
          <label class="form-label">Seleccione tarea</label>
          <select class="form-select" id="selectTarea" required>
            <option value="">Seleccione una tarea</option>
            <option value="todas">📋 TODAS LAS TAREAS</option>
          </select>
        </div>
      </div>
      <div class="row g-3 align-items-end mb-3">
        <div class="col-md-3">
          <label class="form-label">Fecha inicio</label>
          <input type="date" class="form-control" id="fechaInicio" required="">
        </div>
        <div class="col-md-3" id="fechaFinContainer">
          <label class="form-label">Fecha fin</label>
          <input type="date" class="form-control" id="fechaFin" required="">
        </div>
        <div class="col-md-3 d-flex align-items-end">
          <button type="submit" class="btn btn-success w-100" id="btnAsignar">Asignar tarea</button>
        </div>
      </div>
    </form>
    <div class="card mt-4" id="previewTarea" style="display: none;">
      <div class="card-header bg-primary text-white">
        <span id="previewTitulo">Documento - Revisión y archivo de actas de...</span>
      </div>
      <div class="card-body">
        <p><strong>Gestión:</strong> <span id="previewGestion">Gestión administrativa</span></p>
        <p><strong>Dependencia:</strong> <span id="previewDependencia">ORGANOS DIRECTIVOS</span></p>
        <p><strong>AZ/Libro:</strong> <span id="previewAz">AZ-01</span></p>
        <p><strong>Contenido:</strong> <span id="previewContenido">Acta de entrega de apartamento</span></p>
        <p><strong>Tipo:</strong> <span id="previewTipo">Documento</span></p>
        <p><strong>Descripción:</strong> <span id="previewDescripcion">Revisión y archivo de actas de entrega de apartamentos nuevos.</span></p>
        <p><strong>Periodo:</strong> <span id="previewPeriodo">Mensual</span></p>
        <p><strong>Estado:</strong> <span id="previewEstado">Activo</span></p>
      </div>
    </div>
  </div>
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="../js/asignar-tareas.js"></script>
  <?php include '../components/footer.php'; ?>
</body>
</html>