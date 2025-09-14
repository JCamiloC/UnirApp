<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/login.css">
</head>
<body class="bg-light d-flex align-items-center" style="min-height: 100vh;background-image: url('assets/img/fondo.jpg');" >
    <div class="container" >
        <div class="container py-5 h-100">
            <div class="row d-flex justify-content-center align-items-center h-100">
                <div class="col-xl-10" >
                    <div class="card rounded-3 text-black">
                    <div class="row g-0">
                        <div class="col-lg-12">
                        <div class="card-body p-md-5 mx-md-4">

                            <div class="text-center">
                                <img src="assets/img/logo.jpg"
                                    style="width: 185px;" alt="logo">
                                <h4 class="mt-1 mb-5 pb-1">Administrador de tareas</h4>
                            </div>

                            <form id="loginForm">
                            <!-- <p>Please login to your account</p> -->

                            <div class="form-outline mb-4">
                                <input type="text" id="form2Example11" class="form-control" placeholder="Usuario" name="username" required/>
                                <label class="form-label" for="form2Example11">Usuario</label>
                            </div>

                            <div class="form-outline mb-4">
                                <input type="password" id="form2Example22" class="form-control" name="password" required />
                                <label class="form-label" for="form2Example22">Contraseña</label>
                            </div>

                            <div class="text-center pt-1 mb-5 pb-1">
                                <button class="btn btn-primary btn-block fa-lg gradient-custom-2 mb-3" type="submit">Iniciar Sesion</button>
                            </div>

                            </form>
                            
                            <!-- Mensaje de error/éxito -->
                            <div id="mensaje" class="mt-3" style="display: none;"></div>

                        </div>
                        </div>
                    </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/login.js"></script>
</body>
</html>
