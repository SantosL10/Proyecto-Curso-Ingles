<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Periodos</title>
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
            <a href="periodos.php" class="activo"><i class="bi bi-calendar-event"></i>Periodos</a>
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
            <div class="buscador"><i class="bi bi-search"></i><input class="input" type="search" id="buscarPeriodo" placeholder="Buscar periodo"></div>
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
                <h2>Periodos</h2>
                <span class="contador" id="contadorPeriodos"></span>
            </div>
            <div class="tabla-caja">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>Nombre</th>
                            <th>Inicio de clases</th>
                            <th>Fin de clases</th>
                            <th>Inscripción</th>
                            <th>Estado</th>
                            <th class="centro">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tablaPeriodos"></tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<!-- Ventana para AGREGAR / EDITAR PERIODO -->
<dialog class="ventana" id="ventanaAgregar">
    <form id="formPeriodo" novalidate>
        <div class="ventana-titulo">
            <h2 id="tituloVentana"><i class="bi bi-calendar-event"></i> Agregar periodo</h2>
            <button type="button" class="btn-icono cerrar" id="cerrarAgregar" title="Cerrar"><i class="bi bi-x-lg"></i></button>
        </div>

        <!-- Banner dentro del modal -->
        <div id="alertaModal" class="alerta-banner" role="alert">
            <i id="alertaModalIcono" class="bi bi-exclamation-triangle-fill"></i>
            <span id="alertaModalTexto"></span>
        </div>

        <div class="form-rejilla">
            <div class="campo completo">
                <label for="nombre">Nombre</label>
                <input class="input" type="text" id="nombre" placeholder="Ej. S-1-2027">
                <p style="margin: 4px 0 0; font-size: 13px;">Formato del CLE: S-1 (enero-junio) o S-2 (agosto-diciembre) y el año</p>
            </div>
            <div class="campo">
                <label for="fechaInicio">Inicio de clases</label>
                <input class="input" type="date" id="fechaInicio">
            </div>
            <div class="campo">
                <label for="fechaFin">Fin de clases</label>
                <input class="input" type="date" id="fechaFin">
            </div>
        </div>

        <div class="periodo-bloque" style="margin-top: 12px;">
            <h3><span class="chip externo">Externos</span> Subperiodos de externos</h3>
            <p style="margin: 0 0 8px; font-size: 13px;">Al agregar, el sistema divide el periodo a la mitad; puedes ajustar las fechas.</p>
            <div class="form-rejilla">
                <div class="campo">
                    <label for="ext1Inicio">Externos 1 · inicio</label>
                    <input class="input" type="date" id="ext1Inicio">
                </div>
                <div class="campo">
                    <label for="ext1Fin">Externos 1 · fin</label>
                    <input class="input" type="date" id="ext1Fin">
                </div>
                <div class="campo">
                    <label for="ext2Inicio">Externos 2 · inicio</label>
                    <input class="input" type="date" id="ext2Inicio">
                </div>
                <div class="campo">
                    <label for="ext2Fin">Externos 2 · fin</label>
                    <input class="input" type="date" id="ext2Fin">
                </div>
            </div>
        </div>

        <p style="margin: 12px 0 0;">
            <i class="bi bi-info-circle"></i> Las fechas de inscripción se configuran después en
            <a href="../Inscripciones/inscripciones.php"><b>Inscripciones › Control de inscripción</b></a>.
        </p>

        <div class="form-botones">
            <button type="button" class="btn btn-rosa" id="cancelarAgregar"><i class="bi bi-x-lg"></i> Cancelar</button>
            <button type="button" class="btn btn-verde" id="guardarPeriodo"><i class="bi bi-check2"></i> Guardar</button>
        </div>
    </form>
</dialog>

<script>
    const ventana = document.getElementById('ventanaAgregar');
    const cabeceras = { 'Accept': 'application/json' };
    let periodos = [];
    let periodoEditando = null;
    let orden = 0; // 0 = como llega del servidor, 1 = A-Z, -1 = Z-A
    const timersBanner = new WeakMap();

    const estados = { proximo: 'Próximo', actual: 'Actual', concluido: 'Concluido' };
    const textoInscripcion = { sin_configurar: 'Sin configurar', programada: 'Programada', abierta: 'Abierta', cerrada: 'Cerrada' };

    const campoNombre = document.getElementById('nombre');
    const campoInicio = document.getElementById('fechaInicio');
    const campoFin = document.getElementById('fechaFin');
    const ext1Inicio = document.getElementById('ext1Inicio');
    const ext1Fin = document.getElementById('ext1Fin');
    const ext2Inicio = document.getElementById('ext2Inicio');
    const ext2Fin = document.getElementById('ext2Fin');

    // ---------- Banners ----------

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

    function extraerMensajeError(errorData, fallback = 'No se pudo completar la acción.') {
        if (errorData && errorData.errors) {
            const primerCampo = Object.keys(errorData.errors)[0];
            if (primerCampo && errorData.errors[primerCampo][0]) {
                return errorData.errors[primerCampo][0];
            }
        }
        return (errorData && (errorData.message || errorData.mensaje)) || fallback;
    }

    // ---------- Fechas ----------

    // Convierte 2027-02-01 en 01/02/2027
    function formatoFecha(texto) {
        if (!texto) return '-';
        const [anio, mes, dia] = texto.slice(0, 10).split('-');
        return `${dia}/${mes}/${anio}`;
    }

    function utc(texto) {
        const [anio, mes, dia] = texto.split('-').map(Number);
        return Date.UTC(anio, mes - 1, dia);
    }

    function diasEntre(desde, hasta) {
        return Math.round((utc(hasta) - utc(desde)) / 86400000);
    }

    function sumarDias(texto, dias) {
        return new Date(utc(texto) + dias * 86400000).toISOString().slice(0, 10);
    }

    // ---------- Piezas de la tabla ----------

    function celda(contenido) {
        const td = document.createElement('td');
        if (contenido instanceof Node) {
            td.appendChild(contenido);
        } else {
            td.textContent = contenido;
        }
        return td;
    }

    // Estado en texto simple; "Por concluir" en rojo si ya pasó la fecha de fin y nadie lo ha concluido
    function textoEstado(item) {
        const caja = document.createElement('span');
        caja.textContent = estados[item.estado];

        if (item.por_concluir) {
            const aviso = document.createElement('span');
            aviso.className = 'por-concluir';
            aviso.textContent = 'Por concluir';
            caja.appendChild(aviso);
        }

        return caja;
    }

    function botonAccion(icono, titulo, alHacerClic, apagado) {
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'btn-icono';
        boton.title = titulo;
        boton.innerHTML = `<i class="bi ${icono}"></i>`;

        if (apagado) {
            boton.disabled = true;
            boton.style.opacity = '0.35';
            boton.style.cursor = 'not-allowed';
        } else {
            boton.addEventListener('click', alHacerClic);
        }

        return boton;
    }

    function celdaAcciones(botones) {
        const td = document.createElement('td');
        td.className = 'centro';

        const grupo = document.createElement('div');
        grupo.style.display = 'flex';
        grupo.style.justifyContent = 'center';
        grupo.style.gap = '8px';
        botones.forEach(b => grupo.appendChild(b));

        td.appendChild(grupo);
        return td;
    }

    // Fila del periodo (internos)
    function filaPeriodo(cuerpo, p) {
        const concluido = !!p.concluido_at;
        const fila = document.createElement('tr');

        const nombre = document.createElement('b');
        nombre.textContent = p.nombre;

        const botonCambio = concluido
            ? botonAccion('bi-arrow-counterclockwise', 'Reabrir periodo',
                () => cambiar(`/periodos/${p.id}/reabrir`, `¿Reabrir el periodo ${p.nombre}?`, false))
            : botonAccion('bi-check2-circle', 'Concluir periodo',
                () => cambiar(
                    `/periodos/${p.id}/concluir`,
                    `¿Concluir el periodo ${p.nombre}?`,
                    true,
                    'También se concluirán sus dos subperiodos de externos. Todos los alumnos deben tener su resultado.'
                ));

        fila.append(
            celda(nombre),
            celda(formatoFecha(p.fecha_inicio)),
            celda(formatoFecha(p.fecha_fin)),
            celda(p.inscripcion_configurada ? 'Configurada' : 'Sin configurar'),
            celda(textoEstado(p)),
            celdaAcciones([
                botonAccion('bi-pencil', concluido ? 'Reábrelo para editarlo' : 'Editar', () => abrirVentana(p), concluido),
                botonCambio
            ])
        );

        cuerpo.appendChild(fila);
    }

    // Fila de un subperiodo de externos
    function filaSubperiodo(cuerpo, p, s) {
        const concluido = !!s.concluido_at;
        const fila = document.createElement('tr');
        fila.className = 'fila-sub';

        const botonCambio = concluido
            ? botonAccion('bi-arrow-counterclockwise',
                p.concluido_at ? 'Reabre primero el periodo' : 'Reabrir subperiodo',
                () => cambiar(`/subperiodos/${s.id}/reabrir`, `¿Reabrir ${s.nombre}?`, false),
                !!p.concluido_at)
            : botonAccion('bi-check2-circle', 'Concluir subperiodo',
                () => cambiar(
                    `/subperiodos/${s.id}/concluir`,
                    `¿Concluir ${s.nombre}?`,
                    true,
                    'Todos sus alumnos deben tener su resultado.'
                ));

        fila.append(
            celda(s.nombre),
            celda(formatoFecha(s.fecha_inicio)),
            celda(formatoFecha(s.fecha_fin)),
            celda(textoInscripcion[s.inscripcion]),
            celda(textoEstado(s)),
            celdaAcciones([botonCambio])
        );

        cuerpo.appendChild(fila);
    }

    // Concluir (con SweetAlert2) o reabrir (directo); muestra resultado en banner
    async function cambiar(url, tituloConfirmacion, pedirConfirmacion = false, detalle = '') {
        if (pedirConfirmacion) {
            const confirmacion = await Swal.fire({
                title: tituloConfirmacion,
                text: detalle,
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
            const respuesta = await fetch(url, { method: 'PUT', headers: cabeceras });
            const datos = await respuesta.json();

            if (respuesta.ok) {
                mostrarAlertaPagina(datos.message || 'Acción realizada correctamente.', 'exito');
                cargarPeriodos();
            } else {
                mostrarAlertaPagina(extraerMensajeError(datos, 'No se pudo completar la acción.'), 'error');
            }
        } catch (err) {
            mostrarAlertaPagina('Error de conexión al intentar completar la acción.', 'error');
        }
    }

    // ---------- Lista ----------

    // Dibuja la tabla con el buscador y el orden aplicados
    function pintar() {
        const texto = document.getElementById('buscarPeriodo').value.trim().toLowerCase();
        const cuerpo = document.getElementById('tablaPeriodos');
        cuerpo.innerHTML = '';

        let lista = periodos.filter(p => !texto
            || p.nombre.toLowerCase().includes(texto)
            || p.subperiodos.some(s => s.nombre.toLowerCase().includes(texto)));

        if (orden !== 0) {
            lista = [...lista].sort((a, b) => orden * a.nombre.localeCompare(b.nombre, 'es', { numeric: true }));
        }

        let totalSub = 0;

        lista.forEach(p => {
            filaPeriodo(cuerpo, p);
            p.subperiodos.forEach(s => {
                filaSubperiodo(cuerpo, p, s);
                totalSub++;
            });
        });

        document.getElementById('contadorPeriodos').textContent =
            `${lista.length} periodos · ${totalSub} subperiodos de externos`;
    }

    async function cargarPeriodos() {
        try {
            const respuesta = await fetch('/periodos', { headers: cabeceras });
            periodos = await respuesta.json();
            pintar();
        } catch (err) {
            mostrarAlertaPagina('No se pudieron cargar los periodos.', 'error');
        }
    }

    document.getElementById('buscarPeriodo').addEventListener('input', pintar);

    document.getElementById('ordenarNombre').addEventListener('click', () => {
        orden = orden === 1 ? -1 : 1;
        pintar();
    });

    // ---------- Agregar / Editar ----------

    // Pone un valor, salvo que el campo esté bloqueado (subperiodo ya concluido)
    function poner(campo, valor) {
        if (!campo.disabled) campo.value = valor;
    }

    // Propone dividir el periodo a la mitad entre Externos 1 y Externos 2
    function sugerirSubperiodos() {
        const inicio = campoInicio.value;
        const fin = campoFin.value;
        if (!inicio || !fin || fin < inicio) return;

        const total = diasEntre(inicio, fin) + 1;
        if (total < 2) return;

        const mitad = Math.floor(total / 2);
        poner(ext1Inicio, inicio);
        poner(ext1Fin, sumarDias(inicio, mitad - 1));
        poner(ext2Inicio, sumarDias(inicio, mitad));
        poner(ext2Fin, fin);
    }

    // Abre la ventana vacía (Agregar) o con los datos del periodo (Editar)
    function abrirVentana(p) {
        periodoEditando = p;
        document.getElementById('formPeriodo').reset();
        ocultarBanner(document.getElementById('alertaModal'));
        [ext1Inicio, ext1Fin, ext2Inicio, ext2Fin].forEach(c => c.disabled = false);

        document.getElementById('tituloVentana').innerHTML = p
            ? '<i class="bi bi-pencil"></i> Editar periodo'
            : '<i class="bi bi-calendar-event"></i> Agregar periodo';

        if (p) {
            campoNombre.value = p.nombre;
            campoInicio.value = p.fecha_inicio;
            campoFin.value = p.fecha_fin;

            const [s1, s2] = p.subperiodos;
            if (s1) {
                ext1Inicio.value = s1.fecha_inicio;
                ext1Fin.value = s1.fecha_fin;
                ext1Inicio.disabled = ext1Fin.disabled = !!s1.concluido_at;
            }
            if (s2) {
                ext2Inicio.value = s2.fecha_inicio;
                ext2Fin.value = s2.fecha_fin;
                ext2Inicio.disabled = ext2Fin.disabled = !!s2.concluido_at;
            }
        }

        ventana.showModal();
    }

    document.getElementById('abrirAgregar').addEventListener('click', () => abrirVentana(null));
    document.getElementById('cerrarAgregar').addEventListener('click', () => ventana.close());
    document.getElementById('cancelarAgregar').addEventListener('click', () => ventana.close());

    // Al agregar, las fechas de los subperiodos se proponen solas
    [campoInicio, campoFin].forEach(c => c.addEventListener('change', () => {
        if (!periodoEditando) sugerirSubperiodos();
    }));

    // Guardar (crea o edita según el caso) directo con banners
    document.getElementById('guardarPeriodo').addEventListener('click', async () => {
        const nombre = campoNombre.value.trim();
        const fecha_inicio = campoInicio.value;
        const fecha_fin = campoFin.value;
        const externos1_inicio = ext1Inicio.value;
        const externos1_fin = ext1Fin.value;
        const externos2_inicio = ext2Inicio.value;
        const externos2_fin = ext2Fin.value;

        if (!nombre) {
            mostrarAlertaModal('Por favor, especifique el nombre del periodo.', 'error');
            return;
        }
        if (!fecha_inicio || !fecha_fin) {
            mostrarAlertaModal('Por favor, especifique las fechas de inicio y fin de clases.', 'error');
            return;
        }
        if (!externos1_inicio || !externos1_fin || !externos2_inicio || !externos2_fin) {
            mostrarAlertaModal('Por favor, especifique las fechas de ambos subperiodos de externos.', 'error');
            return;
        }

        const datos = {
            nombre,
            fecha_inicio,
            fecha_fin,
            externos1_inicio,
            externos1_fin,
            externos2_inicio,
            externos2_fin
        };

        const url = periodoEditando ? `/periodos/${periodoEditando.id}` : '/periodos';
        const metodo = periodoEditando ? 'PUT' : 'POST';

        try {
            const respuesta = await fetch(url, {
                method: metodo,
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify(datos)
            });

            const resultado = await respuesta.json();

            if (respuesta.ok) {
                ventana.close();
                periodoEditando = null;
                mostrarAlertaPagina(resultado.message || 'Periodo guardado correctamente.', 'exito');
                cargarPeriodos();
            } else {
                mostrarAlertaModal(extraerMensajeError(resultado, 'No se pudo guardar.'), 'error');
            }
        } catch (err) {
            mostrarAlertaModal('Error de conexión al guardar el periodo.', 'error');
        }
    });

    cargarPeriodos();
</script>
<script src="/front/login/sesion.js"></script>
</body>
</html>