<?php
include './header_constancias.php';
include './sidebar_constancias.php';
?>
<main class="container py-4 ciclos-page mt-4" id="constanciaCrearUsuario">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <p class="text-uppercase text-muted small mb-1">Confiduración de Usuarios</p>
            <h1 class="h3 mb-0" id="tituloFormularioSolicitud">Nuevo Usuario</h1>
        </div>
        <a href="./vtaControlUsuario.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Regresar
        </a>
    </div>
    <div id="mensajeUsuario" class="alert d-none" role="alert"></div>
    <div class="card shadow-sm border-0">
        <div class="card-body">
        <form id="formUsuario" novalidate>
            <div class="row g-3">
            <div clas="col-md-6">
                <label for="nombre">Nombre completo:</label>
                <input type="text" class="form-control" id="nombre" name="nombre" required minlength="2" placeholder="Ej. Ana López">
            </div>
            <div clas="col-md-6">
                <label for="usuario">Nombre de usuario:</label>
                <input type="text" class="form-control" id="usuario" name="usuario" required minlength="4" pattern="[a-zA-Z0-9_]+" placeholder="Ej. ana_lopez">
            </div>
            <div clas="col-md-6">
                <label for="correo">Correo electrónico:</label>
                <input type="email" class="form-control" id="correo" name="correo" required placeholder="correo@ejemplo.com">
            </div>
            <div clas="col-md-6">
                <label for="password">Contraseña:</label>
                <input type="password" class="form-control" id="password" name="password" required minlength="8" placeholder="Mínimo 8 caracteres">
            </div>
            <div class="col-md-3">
                        <label for="rol" class="form-label">Rol</label>
                        <select class="form-select" id="rol" name="rol" required>
                            <option value="">Seleccionar...</option>
                            <option value="Administrador">Administrador</option>
                            <option value="Editor">Editor</option>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label for="estatus" class="form-label">Estatus</label>
                        <select class="form-select" id="estatus" name="estatus" required>
                            <option value="Activo">Activo</option>
                            <option value="Inactivo">Inactivo</option>
                        </select>
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-4">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-save"></i> Guardar Usuario
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script src="../controllers/ajxConstanciaUsuario.js"></script>

<?php include './footer_constancias.php'; ?>