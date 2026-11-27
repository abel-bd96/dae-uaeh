<?php
include dirname(__DIR__, 2) . '/constancia-estudios/views/header_constancias.php';
include dirname(__DIR__, 2) . '/constancia-estudios/views/sidebar_constancias.php';
?>

<main class="container py-4 ciclos-page mt-4" id="constanciaCasoEspecial">

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">

            <!-- Encabezado y Botón -->
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
                <div>
                    <p class="text-uppercase text-muted small mb-1">Casos Extraordinarios</p>
                    <h1 class="h3 mb-0">Registro y configuración de Casos extraordinarios</h1>
                </div>
                
                <div class="d-flex gap-2">
                    <div>
                        <input type="search" class="form-control" id="buscarCasoEspecial" placeholder="Buscar no. cuenta">
                    </div>
                    <a href="./vtaCasoEspecialCrear.php" class="btn btn-primary">
                        <i class="bi bi-plus-lg"></i> Nuevo caso extraordinario
                    </a>
                </div>
            </div>

            <!-- Contenedor de mensajes -->
            <div id="mensajeCasoEspecial" class="alert d-none" role="alert"></div>

            <!-- Tabla -->
            <div class="table-responsive border rounded">
                <table class="table table-hover align-middle mb-0" id="tablaCasoEspecial">
                    <thead class="table-light">
                        <tr>
                            <th>No. Cuenta</th>
                            <th>Estatus</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td colspan="2" class="text-center text-muted py-4">
                                Cargando configuraciones...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

</main>

<script src="../controllers/ajxCasoEspecial.js"></script>
<?php include dirname(__DIR__, 2) . '/constancia-estudios/views/footer_constancias.php'; ?>