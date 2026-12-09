<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../login/css/estilos.css">
    <link rel="icon" href="../../img/logo_its.png">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<div class="panel">
    <aside class="menu">
        <div class="menu-nombre">CLE APP</div>
        <a href="../inicio/inicio.php"><i class="bi bi-house-heart"></i>Inicio</a>
        <a href="../Inscripciones/inscripciones.php"><i class="bi bi-journal-text"></i>Inscripciones</a>
        <a href="grupos.php" class="activo"><i class="bi bi-gear"></i>Configuración</a>
        <div class="submenu">
            <a href="grupos.php"><i class="bi bi-collection"></i>Grupos</a>
            <a href="nivel.php"><i class="bi bi-bar-chart-steps"></i>Nivel</a>
            <a href="periodos.php"><i class="bi bi-calendar-event"></i>Periodos</a>
            <a href="usuarios.php" class="activo"><i class="bi bi-people"></i>Usuarios</a>
        </div>
        <div class="menu-salir"><a href="#" id="cerrarSesion"><i class="bi bi-box-arrow-left"></i>Cerrar sesión</a></div>
    </aside>

    <main class="contenido">
        <header class="encabezado">
            <img src="../../img/logo_its.png" alt="Logo ITSCC">
            <h1>Instituto Tecnológico Superior de Ciudad Constitución</h1>
            <div class="usuario"><span id="nombreUsuario"></span><div class="avatar"><i class="bi bi-person"></i></div></div>
        </header>

        <div class="herramientas">
            <div class="buscador"><i class="bi bi-search"></i><input class="input" type="search" id="buscarUsuario" placeholder="Buscar usuario"></div>
            <button type="button" class="btn btn-borde" id="ordenarNombre">Nombre <i class="bi bi-arrow-down-up"></i></button>
            <button type="button" class="btn btn-amarillo separar" id="abrirAgregar"><i class="bi bi-plus-lg"></i> Agregar</button>
        </div>

        <!-- Banner de alerta principal de la vista -->
        <div id="alertaPagina" class="alerta-banner" role="alert">
            <i id="alertaPaginaIcono" class="bi bi-exclamation-triangle-fill"></i>
            <span id="alertaPaginaTexto"></span>
        </div>

        <section class="tarjeta">
            <div class="tarjeta-titulo">
                <h2>Usuarios</h2>
                <span class="contador"></span>
            </div>
            <div class="tabla-caja">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Correo</th>
                            <th>Acceso</th>
                            <th class="centro">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tablaUsuarios"></tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<!-- Ventana para AGREGAR / EDITAR USUARIO -->
<dialog class="ventana" id="ventanaAgregar">
    <form id="formUsuario" novalidate>
        <div class="ventana-titulo">
            <h2 id="tituloVentana"><i class="bi bi-person-plus"></i> Agregar usuario</h2>
            <button type="button" class="btn-icono cerrar" id="cerrarAgregar" title="Cerrar"><i class="bi bi-x-lg"></i></button>
        </div>

        <!-- Banner dentro del modal -->
        <div id="alertaModal" class="alerta-banner" role="alert">
            <i id="alertaModalIcono" class="bi bi-exclamation-triangle-fill"></i>
            <span id="alertaModalTexto"></span>
        </div>

        <div class="form-rejilla">
            <div class="campo completo">
                <label for="nombre">Nombre completo</label>
                <input class="input" type="text" id="nombre" placeholder="Nombre y apellidos">
            </div>
            <div class="campo">
                <label for="user">Correo</label>
                <input class="input" type="email" id="user" placeholder="correo@ejemplo.com">
            </div>
            <div class="campo">
                <label for="password">Contraseña</label>
                <input class="input" type="password" id="password" placeholder="Contraseña">
            </div>
            <div class="campo completo">
                <label for="acceso">Acceso</label>
                <select class="select" id="acceso">
                    <option value="">Selecciona el acceso</option>
                    <option value="consulta">Consulta</option>
                    <option value="docente">Docente</option>
                    <option value="alumno">Alumno</option>
                </select>
            </div>
        </div>

        <div class="form-botones">
            <button type="button" class="btn btn-rosa" id="cancelarAgregar"><i class="bi bi-x-lg"></i> Cancelar</button>
            <button type="button" class="btn btn-verde" id="guardarUsuario"><i class="bi bi-check2"></i> Guardar</button>
        </div>
    </form>
</dialog>

<script>
    const ventana = document.getElementById('ventanaAgregar');
    let usuarioEditando = null;
    let idUsuarioActual = null;
    let existeAdmin = false;
    let esConsulta = false;

    async function obtenerRolSesion() {
        try {
            const resp = await fetch('/sesion', { headers: { 'Accept': 'application/json' } });
            if (resp.ok) {
                const usuario = await resp.json();
                esConsulta = usuario?.rol === 'consulta';
            }
        } catch (e) {
            esConsulta = false;
        }

        if (esConsulta) {
            document.getElementById('abrirAgregar')?.remove();
            document.querySelector('th.centro')?.remove();
        }
    }

    function pintarBanner(el, iconoEl, textoEl, mensaje, tipo = 'error') {
        textoEl.textContent = mensaje;
        el.classList.remove('alerta-exito', 'visible');

        if (tipo === 'exito') {
            el.classList.add('alerta-exito');
            iconoEl.className = 'bi bi-check-circle-fill';
        } else {
            iconoEl.className = 'bi bi-exclamation-triangle-fill';
        }

        void el.offsetWidth;
        el.classList.add('visible');
    }

    function ocultarBanner(el) {
        el.classList.remove('visible', 'alerta-exito');
    }

    function mostrarAlertaPagina(mensaje, tipo = 'error') {
        pintarBanner(
            document.getElementById('alertaPagina'),
            document.getElementById('alertaPaginaIcono'),
            document.getElementById('alertaPaginaTexto'),
            mensaje,
            tipo
        );
    }

    function mostrarAlertaModal(mensaje, tipo = 'error') {
        pintarBanner(
            document.getElementById('alertaModal'),
            document.getElementById('alertaModalIcono'),
            document.getElementById('alertaModalTexto'),
            mensaje,
            tipo
        );
    }

    function extraerMensajeError(errorData, fallback = 'Ocurrió un problema.') {
        if (errorData && errorData.errors) {
            const primerCampo = Object.keys(errorData.errors)[0];
            if (primerCampo && errorData.errors[primerCampo][0]) {
                return errorData.errors[primerCampo][0];
            }
        }
        return (errorData && (errorData.message || errorData.mensaje)) || fallback;
    }

    function abrirVentana(u) {
        if (esConsulta) return;

        usuarioEditando = u;
        document.getElementById('formUsuario').reset();
        ocultarBanner(document.getElementById('alertaModal'));

        document.getElementById('tituloVentana').innerHTML = u
            ? '<i class="bi bi-pencil"></i> Editar usuario'
            : '<i class="bi bi-person-plus"></i> Agregar usuario';

        document.getElementById('password').placeholder = u
            ? 'Dejar en blanco para no cambiar'
            : 'Contraseña';

        const selectAcceso = document.getElementById('acceso');
        const opcionAdmin = selectAcceso.querySelector('option[value="admin"]');
        if (opcionAdmin) opcionAdmin.remove();

        if (u) {
            document.getElementById('nombre').value = u.name;
            document.getElementById('user').value = u.email;
            selectAcceso.value = u.rol === 'admin' ? '' : u.rol;
        } else {
            selectAcceso.value = '';
        }

        ventana.showModal();
    }

    document.getElementById('abrirAgregar')?.addEventListener('click', () => abrirVentana(null));
    document.getElementById('cerrarAgregar').addEventListener('click', () => ventana.close());
    document.getElementById('cancelarAgregar').addEventListener('click', () => ventana.close());

    async function cambiarEstado(u) {
        if (esConsulta) return;

        if (idUsuarioActual !== null && Number(u.id) === Number(idUsuarioActual)) {
            mostrarAlertaPagina('No puedes desactivar tu propio usuario.', 'error');
            return;
        }

        if (u.activo) {
            const confirmacion = await Swal.fire({
                title: '¿Estás seguro que quieres desactivar esto?',
                text: `Vas a desactivar al usuario "${u.name}".`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Aceptar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#ea580c',
                cancelButtonColor: '#6c757d'
            });

            if (!confirmacion.isConfirmed) return;
        }

        try {
            const respuesta = await fetch(`/usuarios/${u.id}/activo`, {
                method: 'PATCH',
                headers: { 'Accept': 'application/json' }
            });

            const datos = await respuesta.json();

            if (respuesta.ok) {
                mostrarAlertaPagina(datos.message || `Usuario ${u.activo ? 'desactivado' : 'activado'} correctamente.`, 'exito');
                cargarUsuarios();
            } else {
                mostrarAlertaPagina(extraerMensajeError(datos, 'No se pudo cambiar el estado.'), 'error');
            }
        } catch (err) {
            mostrarAlertaPagina('Error de conexión al intentar cambiar el estado.', 'error');
        }
    }

    async function cargarUsuarios() {
        try {
            const respuesta = await fetch('/usuarios', { headers: { 'Accept': 'application/json' } });
            const data = await respuesta.json();

            const usuarios = Array.isArray(data) ? data : (data.usuarios || []);
            idUsuarioActual = data.usuario_actual ?? null;
            existeAdmin = Boolean(data.existe_admin);

            const cuerpo = document.getElementById('tablaUsuarios');
            cuerpo.innerHTML = '';

            usuarios.forEach(u => {
                const fila = document.createElement('tr');
                [u.name, u.email, u.rol].forEach(texto => {
                    const celda = document.createElement('td');
                    celda.textContent = texto;
                    fila.appendChild(celda);
                });

                if (!u.activo) fila.style.opacity = '0.5';

                if (!esConsulta) {
                    const acciones = document.createElement('td');
                    acciones.className = 'centro';

                    const grupo = document.createElement('div');
                    grupo.style.display = 'flex';
                    grupo.style.justifyContent = 'center';
                    grupo.style.gap = '8px';

                    const botonEditar = document.createElement('button');
                    botonEditar.type = 'button';
                    botonEditar.className = 'btn-icono';
                    botonEditar.title = 'Editar';
                    botonEditar.innerHTML = '<i class="bi bi-pencil"></i>';
                    botonEditar.addEventListener('click', () => abrirVentana(u));
                    grupo.appendChild(botonEditar);

                    const esMiPropioUsuario = idUsuarioActual !== null && Number(u.id) === Number(idUsuarioActual);
                    if (!esMiPropioUsuario) {
                        const botonEstado = document.createElement('button');
                        botonEstado.type = 'button';
                        botonEstado.className = 'btn-icono';
                        botonEstado.title = u.activo ? 'Desactivar' : 'Activar';
                        botonEstado.innerHTML = u.activo
                            ? '<i class="bi bi-person-x"></i>'
                            : '<i class="bi bi-person-check"></i>';
                        botonEstado.addEventListener('click', () => cambiarEstado(u));
                        grupo.appendChild(botonEstado);
                    }

                    acciones.appendChild(grupo);
                    fila.appendChild(acciones);
                }

                cuerpo.appendChild(fila);
            });

            document.querySelector('.contador').textContent = usuarios.length;
        } catch (err) {
            mostrarAlertaPagina('No se pudieron cargar los usuarios.', 'error');
        }
    }

    (async () => {
        await obtenerRolSesion();
        await cargarUsuarios();
    })();

    document.getElementById('guardarUsuario').addEventListener('click', async () => {
        if (esConsulta) return;

        const nombre = document.getElementById('nombre').value.trim();
        const email = document.getElementById('user').value.trim();
        const password = document.getElementById('password').value;
        const rol = document.getElementById('acceso').value;

        if (!nombre) {
            mostrarAlertaModal('Por favor, especifique el nombre completo.', 'error');
            return;
        }
        if (!email) {
            mostrarAlertaModal('Por favor, especifique el correo electrónico.', 'error');
            return;
        }
        if (!usuarioEditando && !password) {
            mostrarAlertaModal('Por favor, especifique la contraseña.', 'error');
            return;
        }
        if (!rol) {
            mostrarAlertaModal('Por favor, seleccione un acceso.', 'error');
            return;
        }
        if (rol === 'admin') {
            mostrarAlertaModal('No está permitido asignar el rol de administrador.', 'error');
            return;
        }

        const datos = { name: nombre, email, rol };
        if (password) {
            datos.password = password;
        }

        const url = usuarioEditando ? `/usuarios/${usuarioEditando.id}` : '/usuarios';
        const metodo = usuarioEditando ? 'PUT' : 'POST';

        try {
            const respuesta = await fetch(url, {
                method: metodo,
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify(datos)
            });

            const resultado = await respuesta.json();

            if (respuesta.ok) {
                ventana.close();
                usuarioEditando = null;
                mostrarAlertaPagina(resultado.message || 'Operación realizada con éxito.', 'exito');
                cargarUsuarios();
            } else {
                mostrarAlertaModal(extraerMensajeError(resultado, 'No se pudo guardar.'), 'error');
            }
        } catch (err) {
            mostrarAlertaModal('Error de conexión al guardar el usuario.', 'error');
        }
    });

    document.getElementById('buscarUsuario').addEventListener('input', (e) => {
        const texto = e.target.value.toLowerCase();
        const filas = document.querySelectorAll('#tablaUsuarios tr');
        let visibles = 0;

        filas.forEach(fila => {
            const coincide = fila.textContent.toLowerCase().includes(texto);
            fila.style.display = coincide ? '' : 'none';
            if (coincide) visibles++;
        });

        document.querySelector('.contador').textContent = visibles;
    });

    let ordenAscendente = true;

    document.getElementById('ordenarNombre').addEventListener('click', () => {
        const cuerpo = document.getElementById('tablaUsuarios');
        const filas = Array.from(cuerpo.querySelectorAll('tr'));

        filas.sort((a, b) => {
            const nombreA = a.cells[0].textContent;
            const nombreB = b.cells[0].textContent;
            return ordenAscendente
                ? nombreA.localeCompare(nombreB, 'es')
                : nombreB.localeCompare(nombreA, 'es');
        });

        filas.forEach(fila => cuerpo.appendChild(fila));
        ordenAscendente = !ordenAscendente;
    });
</script>
<script src="/front/login/sesion.js"></script>
</body>
</html>