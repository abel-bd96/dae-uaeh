(function () {
    "use strict";

    var endpoint = "../models/modConstanciaCasoEspecial.php";
    var modal;
    var registrosCache = [];

        // ---------------------------------------------------------------
    // Utilidades HTTP
    // ---------------------------------------------------------------
    function solicitar(datos) {
        var parametros = new URLSearchParams();
        Object.keys(datos).forEach(function (clave) {
            if (Array.isArray(datos[clave])) {
                datos[clave].forEach(function (valor) {
                    parametros.append(clave + "[]", valor);
                });
            } else {
                parametros.append(clave, datos[clave]);
            }
        });
        return fetch(endpoint, { method: "POST", body: parametros }).then(function (respuesta) {
            return respuesta.text().then(function (texto) {
                try {
                    var cuerpo = JSON.parse(texto);
                    if (!respuesta.ok || !cuerpo.ok) {
                        throw new Error(cuerpo.mensaje || "No fue posible completar la operación.");
                    }
                    return cuerpo.datos;
                } catch (e) {
                    console.error("Error del servidor:", texto);
                    throw new Error("El servidor devolvió un error.");
                }
            });
        });
    }

    function consultar(accion, texto) {
        var url = endpoint + "?accion=" + encodeURIComponent(accion) + "&texto=" + encodeURIComponent(texto || "");
        return fetch(url).then(function (respuesta) {
            return respuesta.text().then(function (txt) {
                try {
                    var cuerpo = JSON.parse(txt);
                    if (!respuesta.ok || !cuerpo.ok) {
                        throw new Error(cuerpo.mensaje || "Error en la consulta");
                    }
                    return cuerpo.datos || [];
                } catch (e) {
                    console.error("Error del servidor (GET):", txt);
                    throw new Error("El servidor devolvió un error.");
                }
            });
        });
    }

    // Utilidades UI
    function escapeHtml(texto) {
        var div = document.createElement("div");
        div.textContent = texto == null ? "" : texto;
        return div.innerHTML;
    }

    function mostrarMensaje(texto, tipo) {
        var mensaje = document.getElementById("mensajeCasoEspecial") || document.getElementById("mensajeModalCasoEspecial");
        if(!mensaje) return;
        
        mensaje.textContent = texto;
        mensaje.className = "alert alert-" + tipo;
        mensaje.classList.remove("d-none");
        // Autoocultar después de 4 segundos si es éxito
        if (tipo === "success") {
            setTimeout(function () {
                mensaje.classList.add("d-none");
            }, 4000);
        }
    }

    function mostrarMensajeModal(texto, tipo) {
        var mensaje = document.getElementById("mensajeModalCasoEspecial");
        if(!mensaje)return;
        mensaje.textContent = texto;
        mensaje.className = "alert alert-" + tipo;
        mensaje.classList.remove("d-none");
    }

    function limpiarMensajeModal() {
        var mensaje = document.getElementById("mensajeModalCasoEspecial");
        if (!mensaje) return;
        mensaje.textContent = "";
        mensaje.className = "alert d-none";
    }

       // Render de la tabla con Toggle Switch
    function renderTabla(registros) {
        var tbody = document.querySelector("#tablaCasoEspecial tbody");
        
        // ✅ PROTECCIÓN: Si no existe la tabla (porque estamos en la vista de crear), salimos.
        if (!tbody) return; 

        var registrosBloqueados = (registros || []).filter(function (r) {
            return String(r.Estatus).toUpperCase() === "S";
        });

        if (!registrosBloqueados.length) {
            tbody.innerHTML = "<tr><td colspan='2' class='text-center text-muted py-4'>No hay casos extraordinarios bloqueados.</td></tr>";
            return;
        }

        tbody.innerHTML = registrosBloqueados.map(function (r) {
            var idSwitch = "switch_" + String(r.NumeroCuenta).replace(/[^a-zA-Z0-9]/g, "_");
            return (
                "<tr>" +
                "<td>" + escapeHtml(r.NumeroCuenta) + "</td>" +
                "<td>" +
                '<div class="form-check form-switch d-flex align-items-center gap-2 mb-0">' +
                '<input class="form-check-input switch-estatus" type="checkbox" role="switch" ' +
                'id="' + idSwitch + '" ' +
                'data-cuenta="' + escapeHtml(r.NumeroCuenta) + '" ' +
                'checked>' +
                '<label class="form-check-label text-danger" for="' + idSwitch + '">Bloqueado</label>' +
                "</div>" +
                "</td>" +
                "</tr>"
            );
        }).join("");
    }

    // Carga de registros
    function cargarRegistros() {
        // ✅ PROTECCIÓN: Si no existe la tabla, no hacemos la petición
        if (!document.querySelector("#tablaCasoEspecial tbody")) return;

        solicitar({ accion: "listar" })
            .then(function (registros) {
                registrosCache = registros || [];
                renderTabla(registrosCache);
            })
            .catch(function (e) {
                mostrarMensaje(e.message, "danger");
            });
    }

    // Autocompletado de número de cuenta
    function pintarNumeroCuenta(texto) {
        var resultados = document.getElementById("resultadosNumeroCuenta");
        
        // ✅ PROTECCIÓN: Si no existe el contenedor de resultados, salimos
        if (!resultados) return;

        consultar("numeroCuenta", texto)
            .then(function (lista) {
                resultados.innerHTML =
                    lista.map(function (item) {
                        var numero = String(item.NumeroCuenta);
                        return (
                            '<button type="button" class="list-group-item list-group-item-action" ' +
                            'data-nombre="' + escapeHtml(numero) + '">' +
                            escapeHtml(numero) +
                            (item.nombre ? " — " + escapeHtml(item.nombre) : "") +
                            "</button>"
                        );
                    }).join("") || '<div class="text-muted small p-2">No se encontró el número de cuenta.</div>';
            })
            .catch(function (e) {
                mostrarMensaje(e.message, "danger");
            });
    }
    // ---------------------------------------------------------------
    // Modal: solo para NUEVOS registros
    // ---------------------------------------------------------------
    function abrirModalNuevo() {
        document.getElementById("formCasoEspecial").reset();
        document.getElementById("NumeroCuenta").value = "";
        document.getElementById("Estatus").checked = false;
        document.getElementById("labelEstatus").textContent = "Desbloqueado";
        document.getElementById("labelEstatus").className = "form-check-label text-success";
        document.getElementById("resultadosNumeroCuenta").innerHTML = "";
        limpiarMensajeModal();
        modal.show();
    }

    // ---------------------------------------------------------------
    // Inicialización (ÚNICO DOMContentLoaded, al nivel del IIFE)
    // ---------------------------------------------------------------
        document.addEventListener("DOMContentLoaded", function () {
            var modalEl = document.getElementById("modalCasoEspecial");
            if (modalEl) {
                modal = new bootstrap.Modal(modalEl);
            }

            cargarRegistros();

            // ---- Cambio de switch en la tabla ----
            var tablaCuerpo = document.querySelector("#tablaCasoEspecial tbody");
            if (tablaCuerpo) {
                tablaCuerpo.addEventListener("change", function (e) {
                    var input = e.target.closest(".switch-estatus");
                    if (!input) return;

                    var numeroCuenta = input.dataset.cuenta;
                    var nuevoEstatus = input.checked ? "S" : "N";

                    input.disabled = true;

                    solicitar({
                        accion: "actualizar",
                        NumeroCuenta: numeroCuenta,
                        Estatus: nuevoEstatus,
                    })
                        .then(function () {
                            var reg = registrosCache.find(function (item) {
                                return String(item.NumeroCuenta) === String(numeroCuenta);
                            });
                            if (reg) reg.Estatus = nuevoEstatus;

                            renderTabla(registrosCache);
                            mostrarMensaje("Estatus actualizado correctamente.", "success");
                        })
                        .catch(function (err) {
                            input.checked = !input.checked;
                            input.disabled = false;
                            mostrarMensaje(err.message, "danger");
                        });
                });
            }

            // ---- Botón Nuevo ----
            var btnNuevo = document.getElementById("btnNuevoCasoEspecial");
            if (btnNuevo) {
                btnNuevo.addEventListener("click", function () {
                    abrirModalNuevo();
                });
            }

            // ---- Buscador en vivo ----
            var buscarInput = document.getElementById("buscarCasoEspecial");
            if (buscarInput) {
                buscarInput.addEventListener("input", function () {
                    filtrarTabla(this.value);
                });
            }

            var btnLimpiar = document.getElementById("btnLimpiarBusqueda");
            if (btnLimpiar) {
                btnLimpiar.addEventListener("click", function () {
                    if (buscarInput) buscarInput.value = "";
                    filtrarTabla("");
                });
            }

            // ---- Switch de Estatus dentro del modal ----
            var inputEstatus = document.getElementById("Estatus");
            if (inputEstatus) {
                inputEstatus.addEventListener("change", function () {
                    var label = document.getElementById("labelEstatus");
                    if (this.checked) {
                        label.textContent = "Bloqueado";
                        label.className = "form-check-label text-danger";
                    } else {
                        label.textContent = "Desbloqueado";
                        label.className = "form-check-label text-success";
                    }
                });
            }

            // ---- Autocompletado en el modal ----
            var inputNumeroCuenta = document.getElementById("NumeroCuenta");
            if (inputNumeroCuenta) {
                inputNumeroCuenta.addEventListener("input", function () {
                    pintarNumeroCuenta(this.value);
                });
            }

            var resultadosCuenta = document.getElementById("resultadosNumeroCuenta");
            if (resultadosCuenta) {
                resultadosCuenta.addEventListener("click", function (e) {
                    var btn = e.target.closest("button[data-nombre]");
                    if (!btn) return;
                    document.getElementById("NumeroCuenta").value = btn.dataset.nombre;
                    document.getElementById("resultadosNumeroCuenta").innerHTML = "";
                });
            }

                        // ---- Submit del modal ----
            var formCaso = document.getElementById("formCasoEspecial");
            if (formCaso) {
                formCaso.addEventListener("submit", function (e) {
                    e.preventDefault();

                    var datos = {
                        accion: "guardar",
                        NumeroCuenta: document.getElementById("NumeroCuenta").value,
                        Estatus: document.getElementById("Estatus").checked ? "S" : "N",
                    };

                    solicitar(datos)
                        .then(function (resultado) {
                            limpiarMensajeModal();
                            
                            if (document.activeElement && typeof document.activeElement.blur === "function") {
                                document.activeElement.blur();
                            }

                            if (modal) modal.hide();
                            
                            // Verificamos si el PHP nos dijo que fue una actualización
                            if (resultado && resultado.actualizado) {
                                mostrarMensaje("Estatus actualizado correctamente.", "success");
                            } else {
                                mostrarMensaje("Registro guardado correctamente.", "success");
                            }
                            
                            cargarRegistros();
                        })
                        .catch(function (err) {
                            mostrarMensajeModal(err.message, "danger");
                        });
                });
            }
        });
})();
