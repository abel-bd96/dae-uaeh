<?php
include './header_constancias.php';
include './sidebar_constancias.php';
?>
<main class="container py-4 ciclos-page " id="constanciaConfiguracionUsuarios">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="text-uppercase text-muted small mb-1">Configuración</p>
            <h1 class="h3 mb-0">Mi perfil</h1>
        </div>
    </div>
    <!-- Contenedor para mensaje-->
    <div id="mensajePerfil" class="alert d-none" role="alert"></div>

    <form action="formPerfil" novalidate>
        <input type="hidden" id="perfilId" name="id" values="">
        <div class="row g-3">
            <label for="perfilNombre" class="form-label text-muted">Nombre Completo</label>
            <input type="text" class="form-control" id="perfilNOmbre" readonly>
        </div>

        <div class="col-md-6">
            <label for="perfilRol" class="form-control" id="perfilRol" readonly>Rol del sistema</label>
            <input type="text" class="form-control" id="perfilRol" readonly>
        </div>

        <div class="col-md-6">
            <label for="perfilCorreo" class="form-label text-muted">Correo Electrónico</label>
            <input type="email" class="form-control" id="perfilCorreo" name="correo" require placeholder="correo@uaeh.edu.mx"> 
        </div>

        <div class="cold-md-6">
            <label for="perfilPassword" class="form-control" id="perfilPassword">Nueva Contraseña</label>
            <input type="password" class="form-control" minlength="8" placeholder="Dejarla en blanco para no cambiarla">
            <div class="form-text">Si no deseas cambiarla, deja este espacio vacío.</div>
        </div>
        <div class="d-flex justify-content-end mt-4">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save">Guardar cambios</i>
            </button>
        </div>
    </form>
        </div>
        </div>
        
</main>

<script src="../controllers/ajxConstanciaUsuario.js"></script>

<?php include './footer_constancias.php'; ?>