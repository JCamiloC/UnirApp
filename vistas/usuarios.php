<!DOCTYPE html>
<html lang="es">
<?php include '../components/head.php'; ?>
<?php include '../components/header.php'; ?>


<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <button class="btn btn-outline-secondary" onclick="window.location.href='dashboard.php'">Atrás</button>
        <h2 class="mb-0">Gestión de Usuarios</h2>
        <button id="btnNuevoUsuario" class="btn btn-primary">Nuevo Usuario</button>
    </div>
    <div class="table-responsive">
        <table id="tablaUsuarios" class="table table-striped table-bordered align-middle">
            <thead class="table-dark">
                <tr>
                    <th>Nombre</th>
                    <th>Celular</th>
                    <th>Correo</th>
                    <th>Identificación</th>
                    <th>Sede</th>
                    <th>Perfil</th>
                    <th>Estado</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <!-- Modal Usuario Bootstrap -->
    <div class="modal fade" id="modalUsuario" tabindex="-1" aria-labelledby="modalUsuarioLabel" aria-hidden="true">
      <div class="modal-dialog">
        <div class="modal-content">
          <form id="formUsuario">
            <div class="modal-header">
              <h5 class="modal-title" id="modalUsuarioLabel">Usuario</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="usuarioId" name="usuarioId">
                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre</label>
                    <input type="text" class="form-control" id="nombre" name="nombre" required>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password">
                    <div class="form-text text-info">
                        <i class="fas fa-info-circle"></i>
                        <strong>Nuevo usuario:</strong> Campo obligatorio. 
                        <strong>Editar usuario:</strong> Dejar vacío para mantener la contraseña actual.
                    </div>
                </div>
                <div class="mb-3">
                    <label for="celular" class="form-label">Celular</label>
                    <input type="text" class="form-control" id="celular" name="celular">
                </div>
                <div class="mb-3">
                    <label for="correo" class="form-label">Correo</label>
                    <input type="email" class="form-control" id="correo" name="correo">
                </div>
                <div class="mb-3">
                    <label for="identificacion" class="form-label">Identificación</label>
                    <input type="text" class="form-control" id="identificacion" name="identificacion">
                </div>
                <div class="mb-3">
                    <label for="sede" class="form-label">Sede</label>
                    <select class="form-select" id="sede" name="sede" required></select>
                    <!-- Campo oculto para sedes múltiples del supervisor -->
                    <div id="sedesMultiplesContainer" style="display: none;">
                        <label for="sedesMultiples" class="form-label">Sedes Asignadas (Supervisor)</label>
                        <div id="checkboxesSedes" class="border rounded p-2" style="max-height: 200px; overflow-y: auto;">
                            <!-- Los checkboxes se cargarán dinámicamente -->
                        </div>
                        <small class="form-text text-muted">Seleccione las sedes que este supervisor puede gestionar</small>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="perfil" class="form-label">Perfil</label>
                    <select class="form-select" id="perfil" name="perfil" required>
                        <option value="admin">Administrador</option>
                        <option value="empleado">Empleado</option>
                        <option value="supervisor">Supervisor</option>
                        <option value="consejo">Consejo</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="btnCancelarUsuario">Cancelar</button>
              <button type="submit" id="btnGuardarUsuario" class="btn btn-primary">Guardar</button>
            </div>
          </form>
        </div>
      </div>
    </div>
</div>

<script src="../js/usuarios.js"></script>
<?php include '../components/footer.php'; ?>
