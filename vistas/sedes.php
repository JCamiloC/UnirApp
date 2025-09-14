<!DOCTYPE html>
<html lang="es">
<?php include '../components/head.php'; ?>
<?php include '../components/header.php'; ?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <button class="btn btn-outline-secondary" onclick="window.location.href='dashboard.php'">Atrás</button>
        <h2 class="mb-0">Gestión de Sedes</h2>
        <button id="btnNuevaSede" class="btn btn-primary">Nueva Sede</button>
    </div>
    <div class="table-responsive">
        <table id="tablaSedes" class="table table-striped table-bordered align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Nombre</th>
                    <th>Fecha Creación</th>
                    <th>Usuario</th>
                    <th>Fecha Modificación</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <!-- Modal Sede Bootstrap -->
    <div class="modal fade" id="modalSede" tabindex="-1" aria-labelledby="modalSedeLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <form id="formSede">
            <div class="modal-header">
              <h5 class="modal-title" id="modalSedeLabel">Sede</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="sedeId" name="sedeId">
                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre</label>
                    <input type="text" class="form-control" id="nombre" name="nombre" required>
                </div>
                <div class="mb-3">
                    <label for="estado" class="form-label">Estado</label>
                    <select class="form-select" id="estado" name="estado" required>
                        <option value="1">Activo</option>
                        <option value="0">Inactivo</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="btnCancelarSede">Cancelar</button>
              <button type="submit" id="btnGuardarSede" class="btn btn-primary">Guardar</button>
            </div>
          </form>
        </div>
      </div>
    </div>
</div>

<script src="../js/sedes.js"></script>
<?php include '../components/footer.php'; ?>
