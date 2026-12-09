<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nivel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../login/css/estilos.css">
    <link rel="icon" href="../../img/logo_its.png">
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
            <a href="nivel.php" class="activo"><i class="bi bi-bar-chart-steps"></i>Nivel</a>
            <a href="periodos.php"><i class="bi bi-calendar-event"></i>Periodos</a>
            <a href="usuarios.php"><i class="bi bi-people"></i>Usuarios</a>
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
            <div class="buscador"><i class="bi bi-search"></i><input class="input" type="search" id="buscarNivel" placeholder="Buscar nivel"></div>
            <button type="button" class="btn btn-borde" id="ordenarClave">Clave <i class="bi bi-arrow-down-up"></i></button>
            <button type="button" class="btn btn-borde" id="ordenarNombre">Nombre <i class="bi bi-arrow-down-up"></i></button>
            <button type="button" class="btn btn-borde" id="ordenarTipo">Tipo <i class="bi bi-arrow-down-up"></i></button>
            <button type="button" class="btn btn-amarillo separar" id="abrirAgregar"><i class="bi bi-plus-lg"></i> Agregar</button>
        </div>

        <!-- Banner de alerta principal de la vista -->
        <div id="alertaPagina" class="alerta-banner" role="alert">
            <i id="alertaPaginaIcono" class="bi bi-exclamation-triangle-fill"></i>
            <span id="alertaPaginaTexto"></span>
        </div>

        <section class="tarjeta">
            <div class="tarjeta-titulo">
                <h2>Nivel</h2>
                <span class="contador" id="contadorNiveles"></span>
            </div>
            <div class="tabla-caja">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>Clave</th>
                            <th>Nombre</th>
                            <th>Tipo</th>
                            <th class="centro">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tablaNiveles"></tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<!-- Ventana para AGREGAR / EDITAR NIVEL -->
<dialog class="ventana" id="ventanaAgregar">
    <form id="formNivel" novalidate>
        <div class="ventana-titulo">
            <h2 id="tituloVentana"><i class="bi bi-bar-chart-steps"></i> Agregar nivel</h2>
            <button type="button" class="btn-icono cerrar" id="cerrarAgregar" title="Cerrar"><i class="bi bi-x-lg"></i></button>
        </div>

        <!-- Banner dentro del modal -->
        <div id="alertaModal" class="alerta-banner" role="alert">
            <i id="alertaModalIcono" class="bi bi-exclamation-triangle-fill"></i>
            <span id="alertaModalTexto"></span>
        </div>

        <div class="form-rejilla">
            <div class="campo">
                <label for="clave">Clave</label>
                <input class="input" type="text" id="clave" placeholder="Ej. INT-ELE">
            </div>
            <div class="campo">
                <label for="tipo">Tipo</label>
                <select class="select" id="tipo">
                    <option value="">Selecciona el tipo</option>
                    <option value="interno">Interno</option>
                    <option value="externo">Externo</option>
                </select>
            </div>
            <div class="campo completo">
                <label for="nombre">Nombre</label>
                <input class="input" type="text" id="nombre" placeholder="Ej. Elementary">
            </div>
            <div class="campo">
                <label for="orden">Orden</label>
                <input class="input" type="number" id="orden" min="1" placeholder="Ej. 2">
            </div>
        </div>

        <div class="form-botones">
            <button type="button" class="btn btn-rosa" id="cancelarAgregar"><i class="bi bi-x-lg"></i> Cancelar</button>
            <button type="button" class="btn btn-verde" id="guardarNivel"><i class="bi bi-check2"></i> Guardar</button>
        </div>
    </form>
</dialog>

<script>
    const ventana = document.getElementById('ventanaAgregar');
    let nivelEditando = null;
    let esConsulta = false;
    const timersBanner = new WeakMap();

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
        if (timersBanner.has(el)) {
            clearTimeout(timersBanner.get(el));
        }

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

        const timer = setTimeout(() => {
            el.classList.remove('visible', 'alerta-exito');
        }, 10000);

        timersBanner.set(el, timer);
    }

    function ocultarBanner(el) {
        if (timersBanner.has(el)) {
            clearTimeout(timersBanner.get(el));
        }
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

    function extraerMensajeError(errorData, fallback = 'No se pudo guardar.') {
        if (errorData && errorData.errors) {
            const primerCampo = Object.keys(errorData.errors)[0];
            if (primerCampo && errorData.errors[primerCampo][0]) {
                return errorData.errors[primerCampo][0];
            }
        }
        return (errorData && (errorData.message || errorData.mensaje)) || fallback;
    }

    function abrirVentana(n) {
        if (esConsulta) return;

        nivelEditando = n;
        document.getElementById('formNivel').reset();
        ocultarBanner(document.getElementById('alertaModal'));

        document.getElementById('tituloVentana').innerHTML = n
            ? '<i class="bi bi-pencil"></i> Editar nivel'
            : '<i class="bi bi-bar-chart-steps"></i> Agregar nivel';

        if (n) {
            document.getElementById('clave').value = n.clave;
            document.getElementById('tipo').value = n.tipo;
            document.getElementById('nombre').value = n.nombre;
            document.getElementById('orden').value = n.orden;
        }

        ventana.showModal();
    }

    document.getElementById('abrirAgregar')?.addEventListener('click', () => abrirVentana(null));
    document.getElementById('cerrarAgregar').addEventListener('click', () => ventana.close());
    document.getElementById('cancelarAgregar').addEventListener('click', () => ventana.close());

    async function cargarNiveles() {
        try {
            const respuesta = await fetch('/niveles', { headers: { 'Accept': 'application/json' } });
            const niveles = await respuesta.json();
            const tbody = document.getElementById('tablaNiveles');
            tbody.innerHTML = '';

            niveles.forEach(n => {
                const fila = document.createElement('tr');

                const celdaClave = document.createElement('td');
                celdaClave.textContent = n.clave;

                const celdaNombre = document.createElement('td');
                celdaNombre.textContent = n.nombre;

                const celdaTipo = document.createElement('td');
                celdaTipo.textContent = n.tipo.charAt(0).toUpperCase() + n.tipo.slice(1);

                fila.append(celdaClave, celdaNombre, celdaTipo);

                if (!esConsulta) {
                    const celdaAcciones = document.createElement('td');
                    celdaAcciones.className = 'centro';

                    const grupo = document.createElement('div');
                    grupo.style.display = 'flex';
                    grupo.style.justifyContent = 'center';
                    grupo.style.gap = '8px';

                    const botonEditar = document.createElement('button');
                    botonEditar.type = 'button';
                    botonEditar.className = 'btn-icono';
                    botonEditar.title = 'Editar';
                    botonEditar.innerHTML = '<i class="bi bi-pencil"></i>';
                    botonEditar.addEventListener('click', () => abrirVentana(n));

                    grupo.appendChild(botonEditar);
                    celdaAcciones.appendChild(grupo);
                    fila.appendChild(celdaAcciones);
                }

                tbody.appendChild(fila);
            });

            document.getElementById('contadorNiveles').textContent = niveles.length + ' niveles';
        } catch (err) {
            mostrarAlertaPagina('No se pudieron cargar los niveles.', 'error');
        }
    }

    (async () => {
        await obtenerRolSesion();
        await cargarNiveles();
    })();

    document.getElementById('guardarNivel').addEventListener('click', async () => {
        if (esConsulta) return;

        const clave = document.getElementById('clave').value.trim();
        const tipo = document.getElementById('tipo').value;
        const nombre = document.getElementById('nombre').value.trim();
        const orden = document.getElementById('orden').value;

        if (!clave) {
            mostrarAlertaModal('Por favor, especifique la clave.', 'error');
            return;
        }
        if (!tipo) {
            mostrarAlertaModal('Por favor, seleccione el tipo.', 'error');
            return;
        }
        if (!nombre) {
            mostrarAlertaModal('Por favor, especifique el nombre.', 'error');
            return;
        }
        if (!orden) {
            mostrarAlertaModal('Por favor, especifique el orden.', 'error');
            return;
        }

        const datos = { clave, tipo, nombre, orden };
        const url = nivelEditando ? `/niveles/${nivelEditando.id}` : '/niveles';
        const metodo = nivelEditando ? 'PUT' : 'POST';

        try {
            const respuesta = await fetch(url, {
                method: metodo,
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify(datos)
            });

            const resultado = await respuesta.json();

            if (respuesta.ok) {
                ventana.close();
                nivelEditando = null;
                mostrarAlertaPagina(resultado.message || 'Nivel guardado correctamente.', 'exito');
                cargarNiveles();
            } else {
                mostrarAlertaModal(extraerMensajeError(resultado, 'No se pudo guardar.'), 'error');
            }
        } catch (err) {
            mostrarAlertaModal('Error de conexión al guardar el nivel.', 'error');
        }
    });

    document.getElementById('buscarNivel').addEventListener('input', (e) => {
        const texto = e.target.value.toLowerCase();
        let visibles = 0;

        document.querySelectorAll('#tablaNiveles tr').forEach(fila => {
            const coincide = fila.textContent.toLowerCase().includes(texto);
            fila.style.display = coincide ? '' : 'none';
            if (coincide) visibles++;
        });

        document.getElementById('contadorNiveles').textContent = visibles + ' niveles';
    });

    const direcciones = { 0: true, 1: true, 2: true };

    function ordenarPor(columna) {
        const cuerpo = document.getElementById('tablaNiveles');
        const filas = Array.from(cuerpo.querySelectorAll('tr'));
        const ascendente = direcciones[columna];

        filas.sort((a, b) => {
            const resultado = a.cells[columna].textContent
                .localeCompare(b.cells[columna].textContent, 'es', { numeric: true });
            return ascendente ? resultado : -resultado;
        });

        filas.forEach(fila => cuerpo.appendChild(fila));
        direcciones[columna] = !ascendente;
    }

    document.getElementById('ordenarClave').addEventListener('click', () => ordenarPor(0));
    document.getElementById('ordenarNombre').addEventListener('click', () => ordenarPor(1));
    document.getElementById('ordenarTipo').addEventListener('click', () => ordenarPor(2));
</script>
<script src="/front/login/sesion.js"></script>
</body>
</html>