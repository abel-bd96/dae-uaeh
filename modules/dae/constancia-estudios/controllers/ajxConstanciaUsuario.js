(function(){
    "use strict";
    var endpoint = "../models/modConstanciaUsuario.php";

    function mostrarMensaje(texto, tipo){
        var contenedor = document.getElementById("mensajeUsuarios");
        if(!contenedor)return;
        contenedor.textContent = texto || "";
        contenedor.className = "alert alert-" + (tipo || "info");
        contenedor.classList.remove("d-none");
    }
    
    function limpiarMensaje(){
        var contenedor = document.getElementById("mensajeUsuarios");
        if (!contenedor) return;
        contenedor.className = "alert d-none";
        contenedor.textContent = "";
    }

    function escapeHtml(texto){
        var div = document.createElement("div");
        div.textContent = texto || "";
        return div.innerHTML;
    }
    function iniciarFormularioUsuario(){
        var form = document.getElementById("formUsuario");
        if(!form) return;
        form.addEventListener("submit", function(e){
            e.preventDefault();

            var contenedorMensaje = document.getElementById("mensajeUsuario");
            contenedorMensaje.classList.add("d-none");
            //Recolectar los datos del formulario
            var datos = new URLSearchParams(new FormData(form));
            datos.append("accion", "guardar");
            fetch(endpoint,{
                method: "POST",
                body: datos
            })
            .then(function(respuesta){
                return respuesta.text().then(function(texto){
                    var cuerpo = JSON.parse(texto);
                    if(!respuesta.ok || !cuerpo.ok){
                        throw new Error(cuerpo.mensaje || "Error al guardar el usuario.");
                    }
                    return cuerpo;
                })
            })
            .then(function(resultado){
                contenedorMensaje.textContent = "Usuario guardado correctamente. Rediriguiendo...";
                contenedorMensaje.className = "alert alert-success";
                setTimeout(function (){
                    window.location.href = "./vtaControlUsuario.php";
                }, 1500);
            })
            .catch(function(error){
                contenedorMensaje.textContent = error.message;
                contenedorMensaje.className = "alert alert-danger";
            });
        });
    }

    function cargarUsuarios(){
        limpiarMensaje();
        var tbody = document.getElementById("tbodyUsuarios");
        if(!tbody) return;

        fetch(endpoint + "?accion=listar")
        .then(function(respuesta){
            return respuesta.text().then(function(texto){
                try{
                    var cuerpo = JSON.parse(texto);
                    if(!respuesta.ok || !cuerpo.ok){
                        throw new Error("Error al consultar usuarios");
                    }
                    return cuerpo.datos || [];
                } catch (e){
                    console.error("Respuesta invalida", texto);
                    throw new Error("El servidor devolvió un error.");
                }
            });
        })
        .then(function(usuarios){
            if(!usuarios || usuarios.length === 0){
                tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted py-4">No hay isuarios registrados.</td></tr>';
                return;
            }
            tbody.innerHTML = usuarios.map(function(u){
                var nombre = escapeHtml(u.nombre || u.Nombre || "");
                var usuario = escapeHtml(u.usuario || u.Usuario || "");
                var correo = escapeHtml(u.correo || u.Correo || "");
                var rol = escapeHtml(u.rol || u.Rol || "");
                var estatus = escapeHtml(u.estatus || u.Estatus || "");
                var id = escapeHtml(u.id || u.idUsuario || "");

                var badgeEstatus = estatus === "Activo"  || estatus === "1" ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-danger" Inactivo</span>';

                return (
                    "<tr>" +
                    "<td>" +
                    nombre +
                    "</td>" +
                    "<td>" +
                    usuario +
                    "</td>" +
                    "<td>" +
                    correo +
                    "</td>" +
                    "<td>" +
                    rol +
                    "</td>" +
                    "<td>" +
                    badgeEstatus +
                    "</td>" +
                    '<td class="text-end">' +
                    '<button type="button" class="btn btn-sm btn-outline-danger btn-eliminar" data-id="' +
                    id +
                    '">' +
                    '<i class="bi bi-trash"></i> Eliminar' +
                    "</button>" +
                    "</td>" +
                    "</tr>"
                );
            }).join("");
        })
        .catch(function (error) {
            console.error(error);
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Error al cargar los usuarios.</td></tr>';
            mostrarMensaje(error.message, "danger");
        });
    }

    function eliminarUsuario(id) {
        var datos = new URLSearchParams();
        datos.append("accion", "eliminar");
        datos.append("id", id);

        fetch(endpoint, {
            method: "POST",
            body: datos,
        })
            .then(function (respuesta) {
                return respuesta.text().then(function (texto) {
                    var cuerpo = JSON.parse(texto);
                    if (!respuesta.ok || !cuerpo.ok) {
                        throw new Error(cuerpo.mensaje || "Error al eliminar el usuario.");
                    }
                    return cuerpo;
                });
            })
            .then(function (resultado) {
                mostrarMensaje(resultado.mensaje, "success");
                cargarUsuarios(); // Recargamos la tabla para que desaparezca la fila
            })
            .catch(function (error) {
                mostrarMensaje(error.message, "danger");
            });
    }

    function iniciarEventosTabla() {
        var tbody = document.getElementById("tbodyUsuarios");
        if (!tbody) return;

        // Escuchamos los clics en la tabla (delegación de eventos)
        tbody.addEventListener("click", function (e) {
            var btnEliminar = e.target.closest(".btn-eliminar");

            if (btnEliminar) {
                var id = btnEliminar.dataset.id;

                // Confirmación nativa del navegador
                var confirmar = confirm(
                    "¿Estás seguro de que deseas eliminar este usuario? Esta acción no se puede deshacer.",
                );

                if (confirmar) {
                    eliminarUsuario(id);
                }
            }
        });
    }
    function cargarPerfil(){
        var formPerfil = document.getElementById("formPerfil");
        if(!formPerfil) return;
        
        var urlParams = new URLSearchParams(window.location.search);
        var idUsuario = urlParams.get('id') || '1';
        fetch(endpoint + "?accion=consultarPerfil&id=" + idUsuario)
            .then(function (respuesta){
                return respuesta.json();
            })
            .then(function (cuerpo){
                if(!cuerpo.ok) throw new Error(cuerpo.mensaje);

                var u = cuerpo.datos;
                document.getElementById("perfilId").value = u.id;
                document.getElementById("perfilNombre").value = u.nombre;
                document.getElementById("perfilRol").value = u.rol;
                document.getElementById("perfilCorreo").value = u.correo;

            })
            .catch(function (error){
                mostrarMensaje(error.message, "danger");
            });
    }
    function iniciarFormularioPerfil(){
        var formPerfil = document.getElementById("formPerfil");
        if (!formPerfil) return;
        formPerfil.addEventListener("submit", function (e) {
            e.preventDefault();
            limpiarMensaje();

            var datos = new URLSearchParams(new FormData(formPerfil));
            datos.append("accion", "actualizarPerfil");

            var btnSubmit = formPerfil.querySelector('button[type="submit"]');
            var textoOriginal = btnSubmit.innerHTML;
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = 'Guardando... <span class="spinner-border spinner-border-sm"></span>';

            fetch(endpoint, {
                method: "POST",
                body: datos,
            })
                .then(function (respuesta) {
                    return respuesta.json();
                })
                .then(function (cuerpo) {
                    if (!cuerpo.ok) throw new Error(cuerpo.mensaje);

                    mostrarMensaje(cuerpo.mensaje, "success");

                    // Limpiamos el campo de contraseña por seguridad
                    document.getElementById("perfilPassword").value = "";

                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = textoOriginal;
                })
                .catch(function (error) {
                    mostrarMensaje(error.message, "danger");
                    btnSubmit.disabled = false;
                    btnSubmit.innerHTML = textoOriginal;
                });
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        if (document.getElementById("tbodyUsuarios")) {
            cargarUsuarios();
            iniciarEventosTabla();
        } else if (document.getElementById("formUsuario")) {
            iniciarFormularioUsuario();
        }
    });
})();