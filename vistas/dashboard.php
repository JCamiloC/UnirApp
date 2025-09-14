<?php
// Verificar autenticación antes de mostrar el dashboard
require_once '../back/middleware/auth.php';
requireAuth();
?>
<!DOCTYPE html>
<html lang="es">
<?php include '../components/head.php'; ?>
<body class="bg-light">
    <div class="container py-5">
        <?php include '../components/header.php'; ?>
        <div class="text-center d-flex justify-content-center mb-4">
            <div>
                <h3 class="text-center mb-1">Bienvenido, <span id="nombreUsuario" style="color: #3bb18b;"></span></h3>
                <p id="perfilUsuario" class="text-muted mb-0"></p>
            </div>
        </div>
        <p class="text-center mb-5">Seleccione una opción para continuar</p>
        <div class="row g-4 justify-content-center" id="dashboard-options">
            <div class="col-6 col-md-4 col-lg-4 option-admin option-supervisor">
                <div class="card dashboard-option bg-unir-soft text-center p-4 shadow-sm h-100" onclick="window.location.href='gestion-tareas.php'">
                    <span class="dashboard-icon mb-2"><i class="fas fa-tasks fa-2x"></i></span>
                    <span class="dashboard-label">Gestión de tareas</span>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-4 option-admin option-supervisor">
                <div class="card dashboard-option bg-unir-soft text-center p-4 shadow-sm h-100" onclick="window.location.href='asignar-tareas.php'">
                    <span class="dashboard-icon mb-2"><i class="fas fa-user-plus fa-2x"></i></span>
                    <span class="dashboard-label">Asignar Tareas</span>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-4 option-admin option-supervisor">
                <div class="card dashboard-option bg-unir-soft text-center p-4 shadow-sm h-100" onclick="window.location.href='monitorear.php'">
                    <span class="dashboard-icon mb-2"><i class="fas fa-eye fa-2x"></i></span>
                    <span class="dashboard-label">Monitorear Tareas</span>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-4 option-admin option-supervisor option-consejo">
                <div class="card dashboard-option bg-yellow-soft text-center p-4 shadow-sm h-100" onclick="window.location.href='reportes.php'">
                    <span class="dashboard-icon mb-2"><i class="fas fa-chart-bar fa-2x"></i></span>
                    <span class="dashboard-label">Reportes</span>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-4 option-admin">
                <div class="card dashboard-option bg-blue-soft text-center p-4 shadow-sm h-100" onclick="window.location.href='usuarios.php'">
                    <span class="dashboard-icon mb-2"><i class="fas fa-users fa-2x"></i></span>
                    <span class="dashboard-label">Usuarios</span>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-4 option-admin">
                <div class="card dashboard-option bg-blue-soft text-center p-4 shadow-sm h-100" onclick="window.location.href='sedes.php'">
                    <span class="dashboard-icon mb-2 "><i class="fas fa-users fa-2x"></i></span>
                    <span class="dashboard-label ">Gestionar Sedes</span>
                </div>
            </div>
            <!-- Admin: Calificar Proveedores (gestión de plantillas y reportes) -->
            <div class="col-6 col-md-4 col-lg-4 option-admin">
                <div class="card dashboard-option bg-warning-soft text-center p-4 shadow-sm h-100" onclick="window.location.href='calificar-proveedores.php'">
                    <span class="dashboard-icon mb-2"><i class="fas fa-star fa-2x"></i></span>
                    <span class="dashboard-label">Calificar Proveedores</span>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-4 option-consejo">
                <div class="card dashboard-option bg-warning-soft text-center p-4 shadow-sm h-100" onclick="window.location.href='calificar-proveedores.php'">
                    <span class="dashboard-icon mb-2"><i class="fas fa-star fa-2x"></i></span>
                    <span class="dashboard-label">Calificar Proveedores</span>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg-4 option-admin option-supervisor option-consejo">
                <div class="card dashboard-option logout text-center p-4 shadow-sm h-100 bg-danger bg-opacity-10 border-danger" id="logoutBtn">
                    <span class="dashboard-icon mb-2 text-danger"><i class="fas fa-sign-out-alt fa-2x"></i></span>
                    <span class="dashboard-label text-danger">Cerrar Sesión</span>
                </div>
            </div>            
        </div>
    </div>
    <script src="../js/dashboard.js"></script>
    <?php include '../components/footer.php'; ?>
</body>
</html>
