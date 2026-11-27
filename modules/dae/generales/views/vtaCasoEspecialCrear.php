<?php
include dirname(__DIR__, 2) . '/constancia-estudios/views/header_constancias.php';
include dirname(__DIR__, 2) . '/constancia-estudios/views/sidebar_constancias.php';
?>

<main class="container py-4 ciclos-page mt-4" id="constanciaCasoEspecialCrear">
    
    <div class="card shadow-sm border-0">
        <div class="card-body p-4">

            <!-- Encabezado -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <p class="text-uppercase text-muted small mb-1">Casos Extraordinarios</p>
                    <h1 class="h3 mb-0">Nuevo Caso Especial</h1>
                </div>
                <a href="./vtaCasosEspecial.php" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Regresar
                </a>
            </div>

            <!-- Mensajes -->
            <div id="mensajeModalCasoEspecial" class="alert d-none" role="alert"></div>
            
            <!-- Formulario -->
            <form id="formCasoEspecial" novalidate>
                <section class="mb-4">
                    <h3 class="h6 mb-3">Escribe el número de cuenta</h3>
                    <input type="search" class="form-control mb-2" id="NumeroCuenta" placeholder="Ej. 250122" autocomplete="off" required>
                    <div id="resultadosNumeroCuenta" class="list-group"></div>
                </section>

                <section class="mb-4">
                    <h3 class="h6 mb-3">Estatus del caso</h3>
                    <div class="border rounded p-3 d-flex align-items-center" style="max-width: 300px;">
                        <div class="form-check form-switch mb-0 d-flex align-items-center gap-2">
                            <input class="form-check-input fs-5 m-0" type="checkbox" role="switch" id="Estatus" name="Estatus" value="S" checked>
                            <label class="form-check-label text-danger fs-5" for="Estatus" id="labelEstatus" style="cursor: pointer;">
                                Bloqueado
                            </label>
                        </div>
                    </div>
                </section>

                <!-- Botones (Alineados a la derecha) -->
                <div class="d-flex justify-content-end mt-4">
                    <a href="./vtaCasosEspecial.php" class="btn btn-secondary me-2">Cancelar</a>
                    <button type="submit" class="btn btn-primary" id="btnguardar">
                        <i class="bi bi-save"></i> Guardar caso
                    </button>
                </div>
            </form>

        </div>
    </div>

</main>

<script src="../controllers/ajxCasoEspecial.js"></script>
<?php include dirname(__DIR__, 2) . '/constancia-estudios/views/footer_constancias.php'; ?>