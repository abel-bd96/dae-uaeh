<?php
include './header_constancias.php';
include './sidebar_constancias.php';
?>
<main class="container py-4 ciclos-page mt-4" id="constanciaConfiguracionUsuarios">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <p class="text-uppercase text-muted small mb-1">Configuración - Usuarios</p>
            <h1 class="h3 mb-0">Usuarios</h1>
        </div>
        <div class="d-flex gap-2">
            <a href="./vtaControlCrearUsuario.php" class="btn btn-primary">
                <i class="bi bi-plus-lg"></i> Crear Usuario
            </a>
        </div>
    </div>
    <!-- Contenedor para mensaje de alerta -->
    <div id="mensajeUsuarios" class="alert d-none" role="alert"></div>

    <div class="card shadow-sm border-0">
        <div class="tablet-responsive">
            <table class="table table-hover align-middle mb-0" id="tablaUsuarios">
            <thead class="table-light">
            <tr>
                <th scope="col">Nombre</th>
                <th scope="col">Usuario</th>
                <th scope="col">Correo</th>
                <th scope="col">Rol</th>
                <th scope="col">Estatus</th>
                <th scope="col" class="text-end">Acciones</th>  
            </tr>
            </thead>
            <tbody id="tbodyUsuarios">
                <tr>
                    <td colspan="6" class="text-center text-muted py-4">
                        Cargando usuarios
                    </td>
                </tr>
            </tbody>
        </table>
        </div>
    </div>
</div>
        
</main>

<script src="../controllers/ajxConstanciaUsuario.js"></script>

<?php include './footer_constancias.php'; ?>