<?php
session_start();

// Verificar que el usuario esté autenticado
if (!isset($_SESSION['usuario_id']) || !isset($_SESSION['usuario_perfil'])) {
    header('Location: ../index.html');
    exit;
}

// Verificar que sea un empleado
if ($_SESSION['usuario_perfil'] !== 'empleado') {
    header('Location: ../index.html');
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<?php include '../components/head.php'; ?>
<!-- DataTables CSS -->
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
<style>
  .fila-roja { background-color: #ffebee !important; }
  .fila-amarilla { background-color: #fff3e0 !important; }
  .fila-verde { background-color: #e8f5e8 !important; }
  
  /* Estilo para resaltar tareas recién iniciadas */
  .tarea-iniciada-highlight {
    background-color: #d4edda !important;
    border: 2px solid #28a745 !important;
    animation: pulseHighlight 2s ease-in-out;
  }
  
  @keyframes pulseHighlight {
    0% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0.7); }
    50% { box-shadow: 0 0 0 10px rgba(40, 167, 69, 0.2); }
    100% { box-shadow: 0 0 0 0 rgba(40, 167, 69, 0); }
  }
  
  /* Mejorar visibilidad de tareas iniciadas */
  tr:has(td:contains("Iniciada")) {
    font-weight: 500;
  }
</style>
<body class="bg-light">
  <div class="container py-4">
    <div class="text-center mb-5">
      <img src="../assets/img/logo.jpg" style="width: 185px;" alt="logo">
    </div>
    <div class="text-center d-flex justify-content-center mb-4">
      <h3 class="text-center mb-4">Bienvenido</h3>&nbsp;<h3 id="nombreUsuario" style="color: #3bb18b;"></h3>
    </div>
    <div class="d-flex justify-content-between align-items-center mb-4">
      <div></div>
      <p class="text-center mb-0 fs-5 fw-bold">Estas son tus tareas asignadas</p>
      <button class="btn btn-outline-danger" id="btnCerrarSesion">
        <i class="fas fa-arrow-left"></i> Cerrar Sesión
      </button>
    </div>
    <ul class="nav nav-tabs mb-3" id="tabsGestion" role="tablist">
      <li class="nav-item" role="presentation">
        <button class="nav-link active" id="tab-admin" data-bs-toggle="tab" data-bs-target="#tab-pane-admin" type="button" role="tab" aria-selected="true">Administrativa</button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link" id="tab-operativa" data-bs-toggle="tab" data-bs-target="#tab-pane-operativa" type="button" role="tab" aria-selected="false" tabindex="-1">Operativa</button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link" id="tab-contable" data-bs-toggle="tab" data-bs-target="#tab-pane-contable" type="button" role="tab" aria-selected="false" tabindex="-1">Contable</button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link" id="tab-convivencia" data-bs-toggle="tab" data-bs-target="#tab-pane-convivencia" type="button" role="tab" aria-selected="false" tabindex="-1">Convivencia</button>
      </li>
      <li class="nav-item" role="presentation">
        <button class="nav-link" id="tab-sst" data-bs-toggle="tab" data-bs-target="#tab-pane-sst" type="button" role="tab" aria-selected="false" tabindex="-1">SST</button>
      </li>
    </ul>
    <div class="tab-content" id="tabContentGestion">
      <div class="tab-pane fade show active" id="tab-pane-admin" role="tabpanel" aria-labelledby="tab-admin">
        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle bg-white" id="tablaAdmin">
            <thead class="table-light">
              <tr>
                <th>Dependencia</th>
                <th>Contenido</th>
                <th>Estado</th>
                <th>Tiempo Restante</th>
                <th>Acción</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
      <div class="tab-pane fade" id="tab-pane-operativa" role="tabpanel" aria-labelledby="tab-operativa">
        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle bg-white" id="tablaOperativa">
            <thead class="table-light">
              <tr>
                <th>Dependencia</th>
                <th>Contenido</th>
                <th>Estado</th>
                <th>Tiempo Restante</th>
                <th>Acción</th>                
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
      <div class="tab-pane fade" id="tab-pane-contable" role="tabpanel" aria-labelledby="tab-contable">
        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle bg-white" id="tablaContable"><thead class="table-light">
      <tr>
        <th>Dependencia</th>
        <th>Contenido</th>
        <th>Estado</th>
        <th>Tiempo Restante</th>
        <th>Acción</th>
      </tr>
    </thead><tbody>
          <tr class="gestion-contable">
            <td>CONTABILIDAD MENSUAL</td>
            <td>Fotocopia del documento de propietario (s)</td>
            <td>Pendiente</td>
            <td>
              <button class="btn btn-sm btn-info me-2" onclick="verDetalleTarea(2)"><svg class="svg-inline--fa fa-magnifying-glass" aria-hidden="true" focusable="false" data-prefix="fas" data-icon="magnifying-glass" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" data-fa-i2svg=""><path fill="currentColor" d="M416 208c0 45.9-14.9 88.3-40 122.7L502.6 457.4c12.5 12.5 12.5 32.8 0 45.3s-32.8 12.5-45.3 0L330.7 376c-34.4 25.2-76.8 40-122.7 40C93.1 416 0 322.9 0 208S93.1 0 208 0S416 93.1 416 208zM208 352a144 144 0 1 0 0-288 144 144 0 1 0 0 288z"></path></svg><!-- <i class="fas fa-search"></i> Font Awesome fontawesome.com --></button>
              <button class="btn btn-sm btn-success" onclick="iniciarTarea(2)">Iniciar tarea</button>
            </td>
          </tr>
        
          <tr class="gestion-contable">
            <td>SOFTWARE CONTABLE</td>
            <td>Fotocopia del documento de arrendatario (s)</td>
            <td>En curso</td>
            <td>
              <button class="btn btn-sm btn-info me-2" onclick="verDetalleTarea(7)"><svg class="svg-inline--fa fa-magnifying-glass" aria-hidden="true" focusable="false" data-prefix="fas" data-icon="magnifying-glass" role="img" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512" data-fa-i2svg=""><path fill="currentColor" d="M416 208c0 45.9-14.9 88.3-40 122.7L502.6 457.4c12.5 12.5 12.5 32.8 0 45.3s-32.8 12.5-45.3 0L330.7 376c-34.4 25.2-76.8 40-122.7 40C93.1 416 0 322.9 0 208S93.1 0 208 0S416 93.1 416 208zM208 352a144 144 0 1 0 0-288 144 144 0 1 0 0 288z"></path></svg><!-- <i class="fas fa-search"></i> Font Awesome fontawesome.com --></button>
              <button class="btn btn-sm btn-success" onclick="iniciarTarea(7)">Iniciar tarea</button>
            </td>
          </tr>
        </tbody></table>
        </div>
      </div>
      <div class="tab-pane fade" id="tab-pane-convivencia" role="tabpanel" aria-labelledby="tab-convivencia">
        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle bg-white" id="tablaConvivencia">
            <thead class="table-light">
              <tr>
                <th>Dependencia</th>
                <th>Contenido</th>
                <th>Estado</th>
                <th>Tiempo Restante</th>
                <th>Acción</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
      <div class="tab-pane fade" id="tab-pane-sst" role="tabpanel" aria-labelledby="tab-sst">
        <div class="table-responsive">
          <table class="table table-bordered table-hover align-middle bg-white" id="tablaSst">
            <thead class="table-light">
              <tr>
                <th>Dependencia</th>
                <th>Contenido</th>
                <th>Estado</th>
                <th>Tiempo Restante</th>
                <th>Acción</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <!-- Modal Detalle Tarea -->
  <div class="modal fade" id="modalDetalleTarea" tabindex="-1" aria-labelledby="modalDetalleTareaLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalDetalleTareaLabel">Detalle de la Tarea</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <p><strong>Gestión:</strong> <span id="detalleGestion"></span></p>
          <p><strong>Dependencia:</strong> <span id="detalleDependencia"></span></p>
          <p><strong>AZ/Libro:</strong> <span id="detalleAz"></span></p>
          <p><strong>Contenido:</strong> <span id="detalleContenido"></span></p>
          <p><strong>Tipo:</strong> <span id="detalleTipo"></span></p>
          <p><strong>Descripción:</strong> <span id="detalleDescripcion"></span></p>
          <p><strong>Periodo:</strong> <span id="detallePeriodo"></span></p>
          <p><strong>Estado:</strong> <span id="detalleEstado"></span></p>
          <p><strong>Fecha inicio:</strong> <span id="detalleFechaInicio"></span></p>
          <p><strong>Fecha fin:</strong> <span id="detalleFechaFin"></span></p>
          <div id="detalleArchivoSoporte" style="display:none;">
            <p><strong>Archivo de soporte:</strong> <a id="linkArchivoSoporte" href="#" target="_blank">Ver archivo</a></p>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Finalizar Tarea con Soporte -->
  <div class="modal fade" id="modalFinalizarTarea" tabindex="-1" aria-labelledby="modalFinalizarTareaLabel" aria-hidden="true">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="modalFinalizarTareaLabel">Finalizar Tarea</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
        </div>
        <div class="modal-body">
          <div class="alert alert-info">
            <i class="fas fa-info-circle"></i>
            <strong>¡Importante!</strong> Para finalizar la tarea, puedes adjuntar un archivo de soporte (evidencia de la labor realizada).
          </div>
          <form id="formFinalizarTarea" enctype="multipart/form-data">
            <input type="hidden" id="tareaIdFinalizar" name="tareaId">
            <div class="mb-3">
              <label for="archivoSoporte" class="form-label">Archivo de soporte (Opcional)</label>
              <input type="file" class="form-control" id="archivoSoporte" name="soporte" accept=".pdf,.jpg,.jpeg,.png">
              <div class="form-text">Formatos permitidos: PDF, JPG, PNG. Tamaño máximo: 5MB</div>
            </div>
            <div class="mb-3">
              <label for="observacionesFinal" class="form-label">Observaciones finales (Opcional)</label>
              <textarea class="form-control" id="observacionesFinal" name="observaciones" rows="3" placeholder="Describe brevemente el trabajo realizado..."></textarea>
              <div class="form-text">Presiona Enter para agregar un nuevo renglón con la fecha actual</div>
            </div>
          </form>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="button" class="btn btn-success" id="btnConfirmarFinalizar">
            <i class="fas fa-check"></i> Finalizar Tarea
          </button>
        </div>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <!-- jQuery y DataTables -->
  <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
  <script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
  <script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
  <script src="../js/empleados.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
  <script>
    // Función para cerrar sesión correctamente
    document.getElementById('btnCerrarSesion').addEventListener('click', function() {
      if (confirm('¿Estás seguro de que quieres cerrar sesión?')) {
        // Mostrar loading en el botón
        this.disabled = true;
        this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Cerrando...';
        
        fetch('../back/routes/web.php?action=logout', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          credentials: 'same-origin'
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            // Redirigir al login después de cerrar sesión exitosamente
            window.location.href = '../index.html';
          } else {
            alert('Error al cerrar sesión: ' + (data.error || 'Error desconocido'));
            // Restaurar botón
            this.disabled = false;
            this.innerHTML = '<i class="fas fa-arrow-left"></i> Cerrar Sesión';
          }
        })
        .catch(error => {
          console.error('Error:', error);
          alert('Error de conexión al cerrar sesión');
          // Restaurar botón
          this.disabled = false;
          this.innerHTML = '<i class="fas fa-arrow-left"></i> Cerrar Sesión';
        });
      }
    });
  </script>


</body></html>