<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscripciones</title>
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
        <a href="inscripciones.php" class="activo"><i class="bi bi-journal-text"></i>Inscripciones</a>
        <a href="../Configuraciones/grupos.php"><i class="bi bi-gear"></i>Configuración</a>
        <div class="submenu">
            <a href="../Configuraciones/grupos.php"><i class="bi bi-collection"></i>Grupos</a>
            <a href="../Configuraciones/nivel.php"><i class="bi bi-bar-chart-steps"></i>Nivel</a>
            <a href="../Configuraciones/periodos.php"><i class="bi bi-calendar-event"></i>Periodos</a>
            <a href="../Configuraciones/usuarios.php"><i class="bi bi-people"></i>Usuarios</a>
        </div>
        <div class="menu-salir"><a href="#" id="cerrarSesion"><i class="bi bi-box-arrow-left"></i>Cerrar sesión</a></div>
    </aside>

    <main class="contenido">
        <header class="encabezado">
            <img src="../../img/logo_its.png" alt="Logo ITSCC">
            <h1>Instituto Tecnológico Superior de Ciudad Constitución</h1>
            <div class="usuario"><span id="nombreUsuario"></span><div class="avatar"><i class="bi bi-person"></i></div></div>
        </header>

        <!-- Banner de alerta principal de la vista -->
        <div id="alertaPagina" class="alerta-banner" role="alert">
            <i id="alertaPaginaIcono" class="bi bi-exclamation-triangle-fill"></i>
            <span id="alertaPaginaTexto"></span>
        </div>

        <!--
            FECHAS DE INSCRIPCIÓN
         -->
        <section class="tarjeta">
            <div class="tarjeta-titulo">
                <h2>Control de inscripción</h2>
                <select class="select" id="selPeriodo" aria-label="Periodo"></select>
            </div>

            <form id="formControl" novalidate>
                <div class="periodos">
                    <div class="periodo-bloque">
                        <h3><span class="chip interno">Internos</span> Registros internos</h3>
                        <div class="form-rejilla">
                            <div class="campo">
                                <label for="internosDe">Fecha de</label>
                                <input class="input" type="date" id="internosDe">
                            </div>
                            <div class="campo">
                                <label for="internosA">Fecha a</label>
                                <input class="input" type="date" id="internosA">
                            </div>
                        </div>
                        <p style="margin: 12px 0 0;">Estado: <b id="estadoInternos">-</b></p>
                    </div>

                    <div class="periodo-bloque">
                        <h3><span class="chip externo">Externos</span> Registros externos · 2 subperiodos</h3>

                        <p style="margin: 0 0 4px;"><b>Externos 1</b></p>
                        <div class="form-rejilla">
                            <div class="campo">
                                <label for="externos1De">Fecha de</label>
                                <input class="input" type="date" id="externos1De">
                            </div>
                            <div class="campo">
                                <label for="externos1A">Fecha a</label>
                                <input class="input" type="date" id="externos1A">
                            </div>
                        </div>
                        <p style="margin: 8px 0 12px;">Estado: <b id="estadoExternos1">-</b></p>

                        <p style="margin: 0 0 4px;"><b>Externos 2</b></p>
                        <div class="form-rejilla">
                            <div class="campo">
                                <label for="externos2De">Fecha de</label>
                                <input class="input" type="date" id="externos2De">
                            </div>
                            <div class="campo">
                                <label for="externos2A">Fecha a</label>
                                <input class="input" type="date" id="externos2A">
                            </div>
                        </div>
                        <p style="margin: 8px 0 0;">Estado: <b id="estadoExternos2">-</b></p>
                    </div>
                </div>

                <p style="margin: 12px 0 0;"><i class="bi bi-info-circle"></i> Los externos se inscriben por separado a cada subperiodo. Fuera de estas fechas el sistema no permite inscribirse. Sin fechas, la inscripción queda cerrada.</p>

                <div class="form-botones">
                    <button type="button" class="btn btn-verde" id="guardarFechas"><i class="bi bi-check2"></i> Guardar fechas</button>
                </div>
            </form>
        </section>

        <!--
           SOLICITUDES DE INSCRIPCIÓN
        -->
        <div class="herramientas espacio-arriba">
            <div class="buscador"><i class="bi bi-search"></i><input class="input" type="search" id="filtroBuscar" placeholder="Buscar nombre del alumno"></div>
            <select class="select" id="filtroSubperiodo" aria-label="Subperiodo"><option value="">Subperiodo</option></select>
            <select class="select" id="filtroNivel" aria-label="Nivel"><option value="">Nivel</option></select>
            <select class="select" id="filtroHorario" aria-label="Horario"><option value="">Horario</option></select>
            <select class="select" id="filtroEstado" aria-label="Estado">
                <option value="">Estado</option>
                <option value="pendiente">Pendiente</option>
                <option value="aceptada">Aceptada</option>
                <option value="rechazada">Rechazada</option>
            </select>
        </div>

        <section class="tarjeta">
            <div class="tarjeta-titulo">
                <h2 id="tituloTabla">Solicitudes internas</h2>
                <div class="pestanas" role="tablist">
                    <button class="activo" data-ver="internos">Internos</button>
                    <button data-ver="externos">Externos</button>
                </div>
            </div>

            <div id="internos">
                <div class="tabla-caja">
                    <table class="tabla">
                        <thead>
                            <tr>
                                <th>No. Control</th>
                                <th>Nombre</th>
                                <th>Carrera</th>
                                <th>Sem.</th>
                                <th>Nivel</th>
                                <th>Horario</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <div id="externos" hidden>
                <div class="tabla-caja">
                    <table class="tabla acciones-fijas">
                        <thead>
                            <tr>
                                <th>Nombre</th>
                                <th>Correo</th>
                                <th>Ref. Pago</th>
                                <th>Subperiodo</th>
                                <th>Nivel</th>
                                <th>Horario</th>
                                <th>Fecha</th>
                                <th>Estado</th>
                                <th class="centro">Acciones</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>

<!--
     DETALLE / ACEPTAR INSCRIPCIÓN
-->
<dialog class="ventana" id="ventanaDetalle">
    <form novalidate>
        <div class="ventana-titulo">
            <h2 id="tituloDetalle">Aceptar inscripción</h2>
            <button type="button" class="btn-icono cerrar" data-cerrar title="Cerrar"><i class="bi bi-x-lg"></i></button>
        </div>

        <!-- Banner dentro del modal de Detalle -->
        <div id="alertaModalDetalle" class="alerta-banner" role="alert">
            <i id="alertaModalDetalleIcono" class="bi bi-exclamation-triangle-fill"></i>
            <span id="alertaModalDetalleTexto"></span>
        </div>

        <div class="resumen">
            <div><span>Alumno</span><b></b></div>
            <div><span>Nivel</span><b></b></div>
            <div><span>Horario</span><b></b></div>
            <div><span>Salón</span><b></b></div>
            <div id="filaReferencia"><span>Referencia de pago</span><b></b></div>
        </div>

        <div id="bloqueComprobante" style="margin: 12px 0 0;">
            <button type="button" class="btn btn-borde" id="verComprobante"><i class="bi bi-image"></i> Ver comprobante</button>
        </div>

        <div class="form-botones">
            <button type="button" class="btn btn-rosa" data-cerrar><i class="bi bi-x-lg"></i> Cerrar</button>
            <button type="button" class="btn btn-verde" id="confirmarAceptar"><i class="bi bi-check2"></i> Aceptar</button>
        </div>
    </form>
</dialog>

<!--
     COMPROBANTE DE PAGO
-->
<dialog class="ventana" id="ventanaComprobante" style="width: min(900px, 94vw); max-width: none;">
    <form novalidate>
        <div class="ventana-titulo">
            <h2>Comprobante de pago</h2>
            <button type="button" class="btn-icono cerrar" data-cerrar title="Cerrar"><i class="bi bi-x-lg"></i></button>
        </div>

        <p id="referenciaComprobante" style="margin: 0 0 12px;"></p>

        <img id="imagenComprobante" alt="Comprobante de pago" style="display: block; max-width: 100%; max-height: 75vh; margin: 0 auto; border-radius: 8px;">
        <p id="sinComprobante" hidden>No se pudo cargar el comprobante.</p>
    </form>
</dialog>

<!--
     RECHAZAR INSCRIPCIÓN
-->
<dialog class="ventana" id="ventanaRechazar">
    <form novalidate>
        <div class="ventana-titulo">
            <h2><i class="bi bi-person-x"></i> Rechazar inscripción</h2>
            <button type="button" class="btn-icono cerrar" data-cerrar title="Cerrar"><i class="bi bi-x-lg"></i></button>
        </div>

        <!-- Banner dentro del modal de Rechazar -->
        <div id="alertaModalRechazar" class="alerta-banner" role="alert">
            <i id="alertaModalRechazarIcono" class="bi bi-exclamation-triangle-fill"></i>
            <span id="alertaModalRechazarTexto"></span>
        </div>

        <div class="resumen">
            <div><span>Alumno</span><b></b></div>
        </div>

        <div class="campo">
            <label for="motivo">Motivo del rechazo</label>
            <textarea class="input" id="motivo" rows="3" placeholder="Ej. No se encontró el comprobante de pago"></textarea>
        </div>

        <div class="form-botones">
            <button type="button" class="btn btn-borde" data-cerrar>Cancelar</button>
            <button type="button" class="btn btn-rosa" id="confirmarRechazar"><i class="bi bi-x-lg"></i> Rechazar</button>
        </div>
    </form>
</dialog>

<script>
    // Cambiar entre solicitudes Internas y Externas
    document.querySelectorAll('.pestanas button').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('.pestanas button').forEach(x => x.classList.toggle('activo', x === b));
        ['internos', 'externos'].forEach(id => document.getElementById(id).hidden = id !== b.dataset.ver);
        document.getElementById('tituloTabla').textContent = 'Solicitudes ' + (b.dataset.ver === 'internos' ? 'internas' : 'externas');
    }));

    const cabeceras = { 'Accept': 'application/json' };
    const mayuscula = (t) => t.charAt(0).toUpperCase() + t.slice(1);
    const timersBanner = new WeakMap();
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
            document.getElementById('guardarFechas')?.remove();
            document.querySelectorAll('#externos th.centro').forEach(th => th.remove());
        }
    }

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

    function mostrarAlertaModalDetalle(mensaje, tipo = 'error') {
        pintarBanner(
            document.getElementById('alertaModalDetalle'),
            document.getElementById('alertaModalDetalleIcono'),
            document.getElementById('alertaModalDetalleTexto'),
            mensaje,
            tipo
        );
    }

    function mostrarAlertaModalRechazar(mensaje, tipo = 'error') {
        pintarBanner(
            document.getElementById('alertaModalRechazar'),
            document.getElementById('alertaModalRechazarIcono'),
            document.getElementById('alertaModalRechazarTexto'),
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

    // Convierte 13:30 (o 13:30:00) en 1:30 PM
    function a12(texto) {
        const [h, m] = texto.slice(0, 5).split(':').map(Number);
        const sufijo = h >= 12 ? 'PM' : 'AM';
        const h12 = h % 12 === 0 ? 12 : h % 12;
        return `${h12}:${String(m).padStart(2, '0')} ${sufijo}`;
    }

    // Convierte 2027-02-01 (con o sin hora) en 01/02/2027
    function formatoFecha(texto) {
        if (!texto) return '-';
        const [anio, mes, dia] = texto.slice(0, 10).split('-');
        return `${dia}/${mes}/${anio}`;
    }

    // ---------- Solicitudes ----------

    // Agrega una fila a una tabla. Solo los externos llevan acciones:
    // ver y, si está pendiente, aceptar y rechazar
    function agregarFila(cuerpo, textos, inscripcion, conAcciones) {
        const fila = document.createElement('tr');

        textos.forEach((texto, indice) => {
            const celda = document.createElement('td');
            celda.textContent = texto;

            // La última columna de texto es el Estado: ahí va el motivo si lo tiene
            if (indice === textos.length - 1 && inscripcion.motivo_rechazo) {
                const motivo = document.createElement('small');
                motivo.style.display = 'block';
                motivo.textContent = inscripcion.motivo_rechazo;
                celda.appendChild(motivo);
            }

            fila.appendChild(celda);
        });

        if (!conAcciones || esConsulta) {
            cuerpo.appendChild(fila);
            return;
        }

        const acciones = document.createElement('td');
        acciones.className = 'centro';

        const grupo = document.createElement('div');
        grupo.style.display = 'flex';
        grupo.style.justifyContent = 'center';
        grupo.style.gap = '8px';

        const botonVer = document.createElement('button');
        botonVer.type = 'button';
        botonVer.className = 'btn-icono';
        botonVer.title = 'Ver';
        botonVer.innerHTML = '<i class="bi bi-eye"></i>';
        botonVer.addEventListener('click', () => abrirDetalle(inscripcion, false));
        grupo.appendChild(botonVer);

        if (inscripcion.estado === 'pendiente') {
            const botonAceptar = document.createElement('button');
            botonAceptar.type = 'button';
            botonAceptar.className = 'btn-icono';
            botonAceptar.title = 'Aceptar';
            botonAceptar.innerHTML = '<i class="bi bi-check2"></i>';
            botonAceptar.addEventListener('click', () => abrirDetalle(inscripcion, true));
            grupo.appendChild(botonAceptar);

            const botonRechazar = document.createElement('button');
            botonRechazar.type = 'button';
            botonRechazar.className = 'btn-icono';
            botonRechazar.title = 'Rechazar';
            botonRechazar.innerHTML = '<i class="bi bi-x-lg"></i>';
            botonRechazar.addEventListener('click', () => abrirRechazar(inscripcion));
            grupo.appendChild(botonRechazar);
        }

        acciones.appendChild(grupo);
        fila.appendChild(acciones);
        cuerpo.appendChild(fila);
    }

    // ---------- Filtros ----------
    const filtroBuscar = document.getElementById('filtroBuscar');
    const filtroSubperiodo = document.getElementById('filtroSubperiodo');
    const filtroNivel = document.getElementById('filtroNivel');
    const filtroHorario = document.getElementById('filtroHorario');
    const filtroEstado = document.getElementById('filtroEstado');
    let todasInscripciones = [];

    const textoHorario = (i) => `${a12(i.hora_inicio)} - ${a12(i.hora_fin)}`;

    // Nombre del subperiodo de una solicitud externa; "-" si no tiene
    const textoSubperiodo = (i) => i.subperiodo_numero ? `${i.periodo} · Externos ${i.subperiodo_numero}` : '-';

    // Llena un select con valores sin repetir, dejando la primera opción (el título)
    function llenarOpciones(select, valores) {
        const actual = select.value;
        select.length = 1;

        [...new Set(valores)].forEach(valor => {
            const opcion = document.createElement('option');
            opcion.value = valor;
            opcion.textContent = valor;
            select.appendChild(opcion);
        });

        select.value = actual;
    }

    // Dibuja las dos tablas con las solicitudes que pasan los filtros
    // (el filtro de subperiodo solo aplica a los externos)
    function pintarTablas() {
        const texto = filtroBuscar.value.trim().toLowerCase();

        const cuerpoInternos = document.querySelector('#internos tbody');
        const cuerpoExternos = document.querySelector('#externos tbody');
        cuerpoInternos.innerHTML = '';
        cuerpoExternos.innerHTML = '';

        todasInscripciones.forEach(i => {
            const nivel = `${i.clave} · ${i.nivel}`;
            const horario = textoHorario(i);
            const subperiodo = textoSubperiodo(i);

            if (texto && !i.nombre.toLowerCase().includes(texto)) return;
            if (filtroNivel.value && nivel !== filtroNivel.value) return;
            if (filtroHorario.value && horario !== filtroHorario.value) return;
            if (filtroEstado.value && i.estado !== filtroEstado.value) return;

            if (i.tipo === 'interno') {
                agregarFila(cuerpoInternos, [
                    i.numero_control || '-', i.nombre, i.carrera || '-', i.semestre || '-',
                    nivel, horario, formatoFecha(i.fecha), mayuscula(i.estado)
                ], i, false);
            } else {
                if (filtroSubperiodo.value && subperiodo !== filtroSubperiodo.value) return;

                agregarFila(cuerpoExternos, [
                    i.nombre, i.correo, i.referencia || '-', subperiodo,
                    nivel, horario, formatoFecha(i.fecha), mayuscula(i.estado)
                ], i, true);
            }
        });
    }

    // Trae las solicitudes, llena los selects y dibuja las tablas
    async function cargarInscripciones() {
        try {
            const respuesta = await fetch('/inscripciones', { headers: cabeceras });
            todasInscripciones = await respuesta.json();

            const subperiodos = todasInscripciones.filter(i => i.tipo === 'externo' && i.subperiodo_numero).map(textoSubperiodo).sort();
            llenarOpciones(filtroSubperiodo, subperiodos);

            const porHora = [...todasInscripciones].sort((a, b) => a.hora_inicio.localeCompare(b.hora_inicio));
            llenarOpciones(filtroHorario, porHora.map(textoHorario));

            pintarTablas();
        } catch (err) {
            mostrarAlertaPagina('No se pudieron cargar las solicitudes de inscripción.', 'error');
        }
    }

    filtroBuscar.addEventListener('input', pintarTablas);
    [filtroSubperiodo, filtroNivel, filtroHorario, filtroEstado].forEach(s => s.addEventListener('change', pintarTablas));

    // Llena el filtro de Nivel con todos los niveles, internos primero y por orden
    async function cargarFiltroNiveles() {
        try {
            const respuesta = await fetch('/niveles', { headers: cabeceras });
            const niveles = await respuesta.json();

            niveles.sort((a, b) => {
                if (a.tipo !== b.tipo) return a.tipo === 'interno' ? -1 : 1;
                return a.orden - b.orden;
            });

            niveles.forEach(n => {
                const opcion = document.createElement('option');
                opcion.value = `${n.clave} · ${n.nombre}`;
                opcion.textContent = opcion.value;
                filtroNivel.appendChild(opcion);
            });
        } catch (err) {
            mostrarAlertaPagina('No se pudieron cargar los niveles para el filtro.', 'error');
        }
    }

    // ---------- Detalle, comprobante y aceptar ----------
    const ventanaDetalle = document.getElementById('ventanaDetalle');
    const ventanaComprobante = document.getElementById('ventanaComprobante');
    const imagenComprobante = document.getElementById('imagenComprobante');
    const sinComprobante = document.getElementById('sinComprobante');
    let inscripcionDetalle = null;

    // Si la imagen no carga, se avisa en lugar de dejar un hueco
    imagenComprobante.addEventListener('error', () => {
        imagenComprobante.hidden = true;
        sinComprobante.hidden = false;
    });

    // Al cerrar la ventana grande se suelta la imagen
    ventanaComprobante.addEventListener('close', () => {
        imagenComprobante.removeAttribute('src');
    });

    // Abre el detalle de una solicitud; si va a aceptar, muestra el botón Aceptar
    function abrirDetalle(i, aceptando) {
        if (esConsulta) return;

        inscripcionDetalle = i;
        ocultarBanner(document.getElementById('alertaModalDetalle'));

        const resumen = ventanaDetalle.querySelectorAll('.resumen b');
        resumen[0].textContent = i.nombre;
        resumen[1].textContent = `${i.clave} · ${i.nivel}`;
        resumen[2].textContent = `${a12(i.hora_inicio)} - ${a12(i.hora_fin)}`;
        resumen[3].textContent = i.salon;
        resumen[4].textContent = i.referencia || '-';

        // Solo quienes pagaron tienen referencia y comprobante
        const tienePago = !!i.pago_id;
        document.getElementById('filaReferencia').hidden = !tienePago;
        document.getElementById('bloqueComprobante').hidden = !tienePago;

        if (aceptando) {
            document.getElementById('tituloDetalle').textContent = 'Aceptar inscripción';
        } else {
            document.getElementById('tituloDetalle').textContent = 'Detalle de la inscripción';
        }

        document.getElementById('confirmarAceptar').hidden = !aceptando;
        ventanaDetalle.showModal();
    }

    // Botón "Ver comprobante": abre la imagen en grande en otra ventana
    document.getElementById('verComprobante').addEventListener('click', () => {
        if (esConsulta || !inscripcionDetalle) return;

        document.getElementById('referenciaComprobante').textContent =
            `Referencia de pago: ${inscripcionDetalle.referencia || '-'}`;

        sinComprobante.hidden = true;
        imagenComprobante.hidden = false;
        imagenComprobante.src = `/inscripciones/${inscripcionDetalle.id}/comprobante`;
        ventanaComprobante.showModal();
    });

    // Confirmar: acepta la solicitud en el grupo que ya tiene
    document.getElementById('confirmarAceptar').addEventListener('click', async () => {
        if (esConsulta || !inscripcionDetalle) return;

        try {
            const respuesta = await fetch(`/inscripciones/${inscripcionDetalle.id}/aceptar`, {
                method: 'PUT',
                headers: cabeceras
            });

            const resultado = await respuesta.json();

            if (respuesta.ok) {
                ventanaDetalle.close();
                inscripcionDetalle = null;
                mostrarAlertaPagina(resultado.message || 'Inscripción aceptada correctamente.', 'exito');
                cargarInscripciones();
            } else {
                mostrarAlertaModalDetalle(extraerMensajeError(resultado, 'No se pudo aceptar la inscripción.'), 'error');
            }
        } catch (err) {
            mostrarAlertaModalDetalle('Error de conexión al aceptar la inscripción.', 'error');
        }
    });

    // ---------- Rechazar ----------
    const ventanaRechazar = document.getElementById('ventanaRechazar');
    const campoMotivo = document.getElementById('motivo');
    let inscripcionRechazo = null;

    // Abre la ventana de rechazo con el nombre del alumno y el motivo vacío
    function abrirRechazar(i) {
        if (esConsulta) return;

        inscripcionRechazo = i;
        ocultarBanner(document.getElementById('alertaModalRechazar'));
        ventanaRechazar.querySelector('.resumen b').textContent = i.nombre;
        campoMotivo.value = '';
        ventanaRechazar.showModal();
    }

    // Confirmar: rechaza la solicitud y guarda el motivo
    document.getElementById('confirmarRechazar').addEventListener('click', async () => {
        if (esConsulta || !inscripcionRechazo) return;

        const motivo = campoMotivo.value.trim();
        if (!motivo) {
            mostrarAlertaModalRechazar('Por favor, especifique el motivo del rechazo.', 'error');
            return;
        }

        try {
            const respuesta = await fetch(`/inscripciones/${inscripcionRechazo.id}/rechazar`, {
                method: 'PUT',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ motivo })
            });

            const resultado = await respuesta.json();

            if (respuesta.ok) {
                ventanaRechazar.close();
                inscripcionRechazo = null;
                mostrarAlertaPagina(resultado.message || 'Inscripción rechazada correctamente.', 'exito');
                cargarInscripciones();
            } else {
                mostrarAlertaModalRechazar(extraerMensajeError(resultado, 'No se pudo rechazar la inscripción.'), 'error');
            }
        } catch (err) {
            mostrarAlertaModalRechazar('Error de conexión al rechazar la inscripción.', 'error');
        }
    });

    // ---------- Control de inscripción ----------
    const selPeriodo = document.getElementById('selPeriodo');
    const estadosPeriodo = { proximo: 'Próximo', actual: 'Actual', concluido: 'Concluido' };
    const textoInscripcion = { sin_configurar: 'Sin configurar', programada: 'Programada', abierta: 'Abierta', cerrada: 'Cerrada' };
    const camposFechas = ['internosDe', 'internosA', 'externos1De', 'externos1A', 'externos2De', 'externos2A'];
    let periodos = [];

    function periodoElegido() {
        return periodos.find(p => String(p.id) === selPeriodo.value);
    }

    // Muestra las fechas y el estado de inscripción del periodo elegido
    function pintarControl() {
        const p = periodoElegido();
        if (!p) return;

        const [s1, s2] = p.subperiodos;

        document.getElementById('internosDe').value = p.insc_internos_inicio || '';
        document.getElementById('internosA').value = p.insc_internos_fin || '';
        document.getElementById('externos1De').value = s1?.insc_inicio || '';
        document.getElementById('externos1A').value = s1?.insc_fin || '';
        document.getElementById('externos2De').value = s2?.insc_inicio || '';
        document.getElementById('externos2A').value = s2?.insc_fin || '';

        document.getElementById('estadoInternos').textContent = textoInscripcion[p.insc_internos];
        document.getElementById('estadoExternos1').textContent = s1 ? textoInscripcion[s1.inscripcion] : '-';
        document.getElementById('estadoExternos2').textContent = s2 ? textoInscripcion[s2.inscripcion] : '-';

        // Un periodo concluido no se puede cambiar: hay que reabrirlo en Periodos
        const bloqueado = !!p.concluido_at || esConsulta;
        camposFechas.forEach(id => {
            const campo = document.getElementById(id);
            campo.disabled = !!p.concluido_at;
            campo.readOnly = esConsulta;
        });

        const botonGuardar = document.getElementById('guardarFechas');
        if (botonGuardar) {
            botonGuardar.disabled = bloqueado;
            botonGuardar.title = p.concluido_at
                ? 'El periodo está concluido. Reábrelo en Periodos para cambiar sus fechas.'
                : '';
        }
    }

    // Trae los periodos, llena el selector y muestra el elegido
    async function cargarControl() {
        try {
            const respuesta = await fetch('/periodos', { headers: cabeceras });
            periodos = await respuesta.json();

            const anterior = selPeriodo.value;
            selPeriodo.innerHTML = '';

            periodos.forEach(p => {
                const opcion = document.createElement('option');
                opcion.value = p.id;
                opcion.textContent = `${p.nombre} (${estadosPeriodo[p.estado]})`;
                selPeriodo.appendChild(opcion);
            });

            if (anterior) {
                selPeriodo.value = anterior;
            } else {
                // De entrada: el que tiene inscripción abierta; si no hay, el próximo; si no, el más reciente
                let elegido = periodos.find(p => p.insc_internos_abierta || p.subperiodos.some(s => s.insc_abierta));

                if (!elegido) {
                    const proximos = periodos.filter(p => p.estado === 'proximo');
                    if (proximos.length) {
                        elegido = proximos[proximos.length - 1];
                    }
                }

                if (!elegido && periodos.length) {
                    elegido = periodos[0];
                }

                if (elegido) {
                    selPeriodo.value = elegido.id;
                }
            }

            pintarControl();
        } catch (err) {
            mostrarAlertaPagina('No se pudieron cargar los periodos del control de inscripción.', 'error');
        }
    }

    selPeriodo.addEventListener('change', pintarControl);

    // Guardar las fechas del periodo elegido: internos y las de cada subperiodo de externos
    document.getElementById('guardarFechas')?.addEventListener('click', async () => {
        if (esConsulta) return;

        const p = periodoElegido();

        if (!p) {
            mostrarAlertaPagina('Por favor, seleccione un periodo.', 'error');
            return;
        }

        const datos = {
            insc_internos_inicio: document.getElementById('internosDe').value,
            insc_internos_fin: document.getElementById('internosA').value,
            externos1_insc_inicio: document.getElementById('externos1De').value,
            externos1_insc_fin: document.getElementById('externos1A').value,
            externos2_insc_inicio: document.getElementById('externos2De').value,
            externos2_insc_fin: document.getElementById('externos2A').value
        };

        try {
            const respuesta = await fetch(`/periodos/${p.id}/inscripcion`, {
                method: 'PUT',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify(datos)
            });

            const resultado = await respuesta.json();

            if (respuesta.ok) {
                mostrarAlertaPagina(resultado.message || 'Fechas guardadas correctamente.', 'exito');
                cargarControl();
            } else {
                mostrarAlertaPagina(extraerMensajeError(resultado, 'No se pudieron guardar las fechas.'), 'error');
            }
        } catch (err) {
            mostrarAlertaPagina('Error de conexión al guardar las fechas.', 'error');
        }
    });

    // ---------- Abrir y cerrar ventanas ----------
    document.addEventListener('click', e => {
        const abrir = e.target.closest('[data-abrir]');
        if (abrir) document.getElementById(abrir.dataset.abrir).showModal();
        const cerrar = e.target.closest('[data-cerrar]');
        if (cerrar) cerrar.closest('dialog').close();
    });

    (async () => {
        await obtenerRolSesion();
        cargarInscripciones();
        cargarControl();
        cargarFiltroNiveles();
    })();
</script>
<script src="/front/login/sesion.js"></script>
</body>
</html>