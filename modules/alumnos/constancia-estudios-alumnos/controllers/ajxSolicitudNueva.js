(function () {
    "use strict";

    var endpoint = "../models/modAlumnoSolicitudes.php";

    //Valida que estén seleccionado el tipo de firma y si es que necesita calificaciones
    function mostrarContenedorTablaDatos() {
        var tipoFirmaSeleccionado = document.querySelector('input[name="tipoFirma"]:checked');
        var calificacionesSeleccionado = document.querySelector('input[name="calificaciones"]:checked');
        var tabla = document.getElementById("contenedorTablaDatos");
        var botonInfoIncorrecta = document.getElementById("infoIncorrecta");

        if (!tabla) {
            return;
        }

        if (tipoFirmaSeleccionado && calificacionesSeleccionado) {
            tabla.classList.remove("d-none");
            botonInfoIncorrecta.classList.remove("d-none");
        } else {
            tabla.classList.add("d-none");
            botonInfoIncorrecta.classList.add("d-none");
        }
    }

    function cargarDatosCorroborar() {
        solicitar({ accion: "listar", tipoListado: "datosAlumno"})
            .then(function (datos) {
                if (!datos) {
                    mostrarMensaje("No se encontraron los datos del alumno.", "error");
                    return;
                }

                document.getElementById("nombreAlumno").textContent = datos.Nombres || "";

                document.getElementById("apellidoPaterno").textContent = datos.ApellidoPaterno || "";

                document.getElementById("apellidoMaterno").textContent = datos.ApellidoMaterno || "";

                document.getElementById("curp").textContent = datos.CURP || "";

                document.getElementById("unidadAcademica").textContent = datos.Instituto || "";

                document.getElementById("programaEducativo").textContent = datos.ProgramaEducativo || "";

                document.getElementById("numeroCuenta").textContent = datos.NumeroCuenta || "";

                document.getElementById("semestre").textContent = datos.Semestre || "";

                document.getElementById("calidadAlumno").textContent = datos.Calidad || "";
            })
            .catch(function (e) {
                mostrarMensaje(e.message || "En este momento no fue posible cargar tus datos.", "error");
            });
    }
    
    function guardarNuevaConstancia() {
        var formulario = document.getElementById("formNuevaConstancia");

        if (!formulario) {
            mostrarMensaje("No se encontró el formulario de solicitud.", "error");
            return;
        }

        var tipoFirma = formulario.querySelector('[name="tipoFirma"]:checked')?.value;
        var calificaciones = formulario.querySelector('[name="calificaciones"]:checked')?.value;

        if (!tipoFirma || !calificaciones) {
            mostrarMensaje("Debes seleccionar el tipo de firma y definir si deseas incluir calificaciones.", "warning");
            return;
        }

        var botonGuardar = formulario.querySelector('[type="submit"]');

        // Prevenir envíos duplicados
        if (botonGuardar && botonGuardar.disabled) {
            return;
        }

        // Guardar el estado original del botón
        var textoOriginal = botonGuardar ? botonGuardar.innerHTML : "";

        // Deshabilitar para evitar guardado en doble clic
        if (botonGuardar) {
            botonGuardar.disabled = true;
            botonGuardar.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Guardando la solicitud...';
        }

        var datos = {
            tipoFirma: tipoFirma,
            calificaciones: calificaciones,
        };

        // Ejecutar la petición al modelo PHP
        solicitar(datos, endpoint + "?accion=guardar")
            .then(function (resultado) {
                mostrarMensaje("Tu solicitud se registró correctamente. Folio: " + resultado.idSolicitud, "success");
            })

            .catch(function (error) {
                mostrarMensaje(error.message, "error");
            })

            .finally(function () {
                // Restaurar el botón
                if (botonGuardar) {
                    botonGuardar.disabled = false;
                    botonGuardar.innerHTML = textoOriginal;
                }
            });
    }

    document.addEventListener("DOMContentLoaded", function () {
        // Se necesita verificar que esté seleccionada alguna opción en ambos input
        document.querySelectorAll('input[name="tipoFirma"], input[name="calificaciones"]').forEach(function (radio) {
            radio.addEventListener("change", mostrarContenedorTablaDatos);
        });

        mostrarContenedorTablaDatos();
        cargarDatosCorroborar();

        //Interacción con botones
        document.addEventListener("click", function (evento) {
            var botonInfoIncorrecta = evento.target.closest('[name="infoIncorrecta"]');
            if (botonInfoIncorrecta) {
                Swal.fire({
                    title: "¿Tu información es incorrecta?",
                    html: '<div style="text-align: left">Si la información mostrada es incorrecta o requieres algún dato adicional, comunícate al correo <a href="mailto:validacionesdae@uaeh.edu.mx">validacionesdae@uaeh.edu.mx </a> o al teléfono <strong>771 71 72 000, ext. 48514,</strong> para solicitar tu constancia.</div>',
                    icon: "warning",
                    reverseButtons: true,
                    focusCancel: true,
                    showCancelButton: true,
                    cancelButtonText: "Revisar de nuevo",
                    confirmButtonColor: "#28a745",
                    confirmButtonText: "De acuerdo, salir",
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = "./vtaAlumnoSolicitudes.php";
                    }
                });
            }
            var formularioNuevaConstancia = document.getElementById("formNuevaConstancia");
            if (formularioNuevaConstancia) {
                formularioNuevaConstancia.addEventListener("submit", function (evento) {
                    evento.preventDefault();
                    guardarNuevaConstancia();
                });
            }
        });
    });
})();
