<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Grupos</title>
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
            <a href="grupos.php" class="activo"><i class="bi bi-collection"></i>Grupos</a>
            <a href="nivel.php"><i class="bi bi-bar-chart-steps"></i>Nivel</a>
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
            <div class="buscador"><i class="bi bi-search"></i><input class="input" type="search" id="buscarGrupo" placeholder="Buscar por nivel, salón o docente"></div>
            <select class="select" id="filtroPeriodo" aria-label="Periodo"></select>
            <select class="select" id="filtroTipo" aria-label="Tipo">
                <option value="">Todos los tipos</option>
                <option value="interno">Interno</option>
                <option value="externo">Externo</option>
            </select>
            <select class="select" id="filtroSubperiodo" aria-label="Subperiodo">
                <option value="">Todos los subperiodos</option>
                <option value="1">Externos 1</option>
                <option value="2">Externos 2</option>
            </select>
            <button type="button" class="btn btn-amarillo separar" id="abrirAgregar"><i class="bi bi-plus-lg"></i> Agregar grupo</button>
        </div>

        <!-- Banner de alerta principal de la vista -->
        <div id="alertaPagina" class="alerta-banner" role="alert">
            <i id="alertaPaginaIcono" class="bi bi-exclamation-triangle-fill"></i>
            <span id="alertaPaginaTexto"></span>
        </div>

        <section class="tarjeta">
            <div class="tarjeta-titulo">
                <h2>Grupos</h2>
                <span class="contador" id="contadorGrupos"></span>
            </div>
            <div class="tabla-caja">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>Grupo</th>
                            <th>Subperiodo</th>
                            <th>Horario</th>
                            <th>Aula</th>
                            <th>Docente</th>
                            <th>Inscritos</th>
                            <th class="centro">Acciones</th>
                        </tr>
                    </thead>
                    <tbody id="tablaGrupos"></tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<!-- Ventana para AGREGAR / EDITAR GRUPO -->
<dialog class="ventana" id="ventanaGrupo">
    <form id="formGrupo" novalidate>
        <div class="ventana-titulo">
            <h2 id="tituloVentana">Agregar grupo</h2>
            <button type="button" class="btn-icono cerrar" id="cerrarGrupo" title="Cerrar"><i class="bi bi-x-lg"></i></button>
        </div>

        <!-- Banner dentro del modal de Grupo -->
        <div id="alertaModalGrupo" class="alerta-banner" role="alert">
            <i id="alertaModalGrupoIcono" class="bi bi-exclamation-triangle-fill"></i>
            <span id="alertaModalGrupoTexto"></span>
        </div>

        <div class="form-rejilla">
            <div class="campo">
                <label for="gPeriodo">Periodo</label>
                <select class="select" id="gPeriodo"></select>
            </div>
            <div class="campo">
                <label for="gTipo">Tipo</label>
                <select class="select" id="gTipo">
                    <option value="interno">Interno</option>
                    <option value="externo">Externo</option>
                </select>
            </div>
            <div class="campo completo" id="campoSubperiodo" hidden>
                <label for="gSubperiodo">Subperiodo</label>
                <select class="select" id="gSubperiodo"></select>
            </div>
            <div class="campo completo">
                <label for="gNivel">Nivel</label>
                <select class="select" id="gNivel"></select>
            </div>
            <div class="campo">
                <label for="gHoraInicio">Hora inicio</label>
                <select class="select" id="gHoraInicio"></select>
            </div>
            <div class="campo">
                <label for="gHoraFin">Hora fin</label>
                <select class="select" id="gHoraFin"></select>
            </div>
            <div class="campo">
                <label for="gSalon">Salón</label>
                <input class="input" type="text" id="gSalon" list="listaSalones" maxlength="10" placeholder="Ej. CLE1" autocomplete="off">
                <datalist id="listaSalones"></datalist>
            </div>
            <div class="campo">
                <label for="gCupo">Cupo</label>
                <input class="input" type="number" id="gCupo" min="1" placeholder="Ej. 30">
            </div>
            <div class="campo completo" id="campoDocente">
                <label for="gDocente">Docente</label>
                <select class="select" id="gDocente"></select>
            </div>
        </div>

        <div class="form-botones">
            <button type="button" class="btn btn-rosa" id="cancelarGrupo"><i class="bi bi-x-lg"></i> Cancelar</button>
            <button type="button" class="btn btn-verde" id="guardarGrupo"><i class="bi bi-check2"></i> Guardar</button>
        </div>
    </form>
</dialog>

<!-- Ventana para ASIGNAR DOCENTE -->
<dialog class="ventana" id="ventanaDocente">
    <form id="formDocente" novalidate>
        <div class="ventana-titulo">
            <h2>Asignar docente</h2>
            <button type="button" class="btn-icono cerrar" id="cerrarDocente" title="Cerrar"><i class="bi bi-x-lg"></i></button>
        </div>

        <!-- Banner dentro del modal de Docente -->
        <div id="alertaModalDocente" class="alerta-banner" role="alert">
            <i id="alertaModalDocenteIcono" class="bi bi-exclamation-triangle-fill"></i>
            <span id="alertaModalDocenteTexto"></span>
        </div>

        <div class="resumen">
            <div><span>Grupo</span><b></b></div>
            <div><span>Horario</span><b></b></div>
            <div><span>Aula</span><b></b></div>
            <div><span>Periodo</span><b></b></div>
        </div>

        <div class="campo">
            <label for="selDocente">Docente</label>
            <select class="select" id="selDocente"></select>
            <small class="ayuda">Solo aparecen los docentes que no tienen otro grupo a esta hora en el periodo.</small>
        </div>

        <div class="form-botones">
            <button type="button" class="btn btn-borde" id="quitarDocente" style="margin-right: auto; color: #8a2f22;">Quitar docente</button>
            <button type="button" class="btn btn-rosa" id="cancelarDocente"><i class="bi bi-x-lg"></i> Cancelar</button>
            <button type="button" class="btn btn-verde" id="guardarDocente"><i class="bi bi-check2"></i> Guardar</button>
        </div>
    </form>
</dialog>

<script>
    const cabeceras = { 'Accept': 'application/json' };
    const filtroPeriodo = document.getElementById('filtroPeriodo');
    const filtroTipo = document.getElementById('filtroTipo');
    const filtroSubperiodo = document.getElementById('filtroSubperiodo');
    const buscar = document.getElementById('buscarGrupo');
    const timersBanner = new WeakMap();
    let grupos = [];
    let periodos = [];
    let esConsulta = false;

    const acciones = {};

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

    function mostrarAlertaModalGrupo(mensaje, tipo = 'error') {
        pintarBanner(
            document.getElementById('alertaModalGrupo'),
            document.getElementById('alertaModalGrupoIcono'),
            document.getElementById('alertaModalGrupoTexto'),
            mensaje,
            tipo
        );
    }

    function mostrarAlertaModalDocente(mensaje, tipo = 'error') {
        pintarBanner(
            document.getElementById('alertaModalDocente'),
            document.getElementById('alertaModalDocenteIcono'),
            document.getElementById('alertaModalDocenteTexto'),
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

    function a12(texto) {
        const [h, m] = texto.slice(0, 5).split(':').map(Number);
        const sufijo = h >= 12 ? 'PM' : 'AM';
        const h12 = h % 12 === 0 ? 12 : h % 12;
        return `${h12}:${String(m).padStart(2, '0')} ${sufijo}`;
    }

    function fechaCorta(texto) {
        const [, mes, dia] = texto.slice(0, 10).split('-');
        return `${dia}/${mes}`;
    }

    function llenarSelect(select, textoInicial, items, etiqueta) {
        select.innerHTML = '';
        const inicial = document.createElement('option');
        inicial.value = '';
        inicial.textContent = textoInicial;
        select.appendChild(inicial);

        items.forEach(item => {
            const opcion = document.createElement('option');
            opcion.value = item.id;
            opcion.textContent = etiqueta(item);
            select.appendChild(opcion);
        });
    }

    function boton(accion, id, icono, titulo, rojo) {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'btn-icono';
        b.title = titulo;
        b.dataset.accion = accion;
        b.dataset.id = id;
        b.innerHTML = `<i class="bi ${icono}"></i>`;

        if (rojo) {
            b.style.color = '#b5432f';
            b.style.background = '#fbe3e0';
        }

        return b;
    }

    function celdaInscritos(g) {
        const celda = document.createElement('td');
        const registrados = Number(g.registrados);
        const cupo = Number(g.cupo);

        let texto = `${registrados} / ${cupo}`;
        if (registrados >= cupo) {
            texto += ' · Lleno';
        } else if (registrados / cupo >= 0.8) {
            texto += ' · Casi lleno';
        }

        celda.textContent = texto;
        return celda;
    }

    function pintarTabla() {
        const texto = buscar.value.toLowerCase();
        const cuerpo = document.getElementById('tablaGrupos');
        cuerpo.innerHTML = '';

        const visibles = grupos.filter(g => {
            if (Number(g.periodo_id) !== Number(filtroPeriodo.value)) return false;
            if (filtroTipo.value && g.tipo !== filtroTipo.value) return false;
            if (filtroSubperiodo.value && String(g.subperiodo_numero) !== filtroSubperiodo.value) return false;

            const linea = `${g.clave} ${g.nivel} ${g.salon} ${g.docente || ''}`.toLowerCase();
            return linea.includes(texto);
        });

        visibles.forEach(g => {
            const fila = document.createElement('tr');
            if (!g.activo) {
                fila.style.opacity = '0.5';
            }

            const celdaGrupo = document.createElement('td');
            celdaGrupo.textContent = `${g.clave} · ${g.nivel}`;
            if (!g.activo) {
                celdaGrupo.textContent += ' (Inactivo)';
            }

            const celdaSubperiodo = document.createElement('td');
            celdaSubperiodo.textContent = g.subperiodo_numero ? `Externos ${g.subperiodo_numero}` : '-';

            const celdaHorario = document.createElement('td');
            celdaHorario.textContent = `${a12(g.hora_inicio)} - ${a12(g.hora_fin)}`;

            const celdaAula = document.createElement('td');
            celdaAula.textContent = g.salon;

            const celdaDocente = document.createElement('td');
            celdaDocente.textContent = g.docente || 'Sin asignar';
            if (!g.docente) {
                celdaDocente.style.opacity = '0.6';
            }

            fila.append(celdaGrupo, celdaSubperiodo, celdaHorario, celdaAula, celdaDocente, celdaInscritos(g));

            if (!esConsulta) {
                const celdaAcciones = document.createElement('td');
                celdaAcciones.className = 'centro';

                const grupoBotones = document.createElement('div');
                grupoBotones.style.display = 'flex';
                grupoBotones.style.justifyContent = 'center';
                grupoBotones.style.gap = '8px';

                let tituloEstado = 'Desactivar grupo';
                if (!g.activo) {
                    tituloEstado = 'Activar grupo';
                }

                grupoBotones.append(
                    boton('editar', g.id, 'bi-pencil', 'Editar grupo'),
                    boton('docente', g.id, 'bi-person-plus', 'Asignar docente'),
                    boton('estado', g.id, 'bi-power', tituloEstado)
                );
                celdaAcciones.appendChild(grupoBotones);
                fila.appendChild(celdaAcciones);
            }

            cuerpo.appendChild(fila);
        });

        const sinDocente = visibles.filter(g => g.activo && !g.docente_id).length;
        document.getElementById('contadorGrupos').textContent = `${visibles.length} grupos · ${sinDocente} sin docente`;
    }

    document.getElementById('tablaGrupos').addEventListener('click', e => {
        if (esConsulta) return;

        const clic = e.target.closest('button[data-accion]');
        if (!clic) return;

        const grupo = grupos.find(g => String(g.id) === clic.dataset.id);
        const accion = acciones[clic.dataset.accion];

        if (grupo && accion) {
            accion(grupo);
        }
    });

    async function cargarGrupos() {
        try {
            const respuesta = await fetch('/grupos', { headers: cabeceras });
            grupos = await respuesta.json();
            pintarTabla();
        } catch (err) {
            mostrarAlertaPagina('No se pudieron cargar los grupos.', 'error');
        }
    }

    async function iniciar() {
        try {
            await obtenerRolSesion();

            const respuesta = await fetch('/periodos', { headers: cabeceras });
            periodos = await respuesta.json();

            llenarSelect(filtroPeriodo, 'Periodo', periodos, p => p.nombre);
            if (periodos.length) {
                filtroPeriodo.value = periodos[0].id;
            }

            await cargarGrupos();
        } catch (err) {
            mostrarAlertaPagina('Error al cargar los datos iniciales.', 'error');
        }
    }

    iniciar();

    filtroPeriodo.addEventListener('change', pintarTabla);
    filtroTipo.addEventListener('change', pintarTabla);
    filtroSubperiodo.addEventListener('change', pintarTabla);
    buscar.addEventListener('input', pintarTabla);

    const ventana = document.getElementById('ventanaGrupo');
    const gPeriodo = document.getElementById('gPeriodo');
    const gTipo = document.getElementById('gTipo');
    const gSubperiodo = document.getElementById('gSubperiodo');
    const gNivel = document.getElementById('gNivel');
    const gHoraInicio = document.getElementById('gHoraInicio');
    const gHoraFin = document.getElementById('gHoraFin');
    const gSalon = document.getElementById('gSalon');
    const gCupo = document.getElementById('gCupo');
    const gDocente = document.getElementById('gDocente');
    let niveles = [];
    let grupoEditando = null;

    // Ahora interno y externo usan horas completas (paso de 60 minutos)
    function llenarHoras(inicio = gHoraInicio.value, fin = gHoraFin.value) {
        const paso = 60;

        [[gHoraInicio, inicio], [gHoraFin, fin]].forEach(([select, valor]) => {
            const horas = [];
            for (let t = 7 * 60; t <= 21 * 60; t += paso) {
                const h = String(Math.floor(t / 60)).padStart(2, '0');
                const m = String(t % 60).padStart(2, '0');
                horas.push({ id: `${h}:${m}` });
            }
            if (valor && !horas.some(x => x.id === valor)) horas.push({ id: valor });
            horas.sort((a, b) => a.id.localeCompare(b.id));

            llenarSelect(select, 'Selecciona la hora', horas, x => a12(x.id));
            select.value = valor;
        });
    }

    // Interno: hora fin = inicio + 1 hora. Externo: inicio + 2 horas.
    function calcularHoraFin() {
        if (!gHoraInicio.value) return;

        let duracion = 1;
        if (gTipo.value === 'externo') {
            duracion = 2;
        }

        const [h, m] = gHoraInicio.value.split(':').map(Number);
        const minutosFin = h * 60 + m + duracion * 60;

        if (minutosFin > 21 * 60) {
            gHoraFin.value = '';
            mostrarAlertaModalGrupo('Con esa hora de inicio el grupo terminaría después de las 9:00 PM. Elige una hora más temprana.', 'error');
            return;
        }

        const hh = String(Math.floor(minutosFin / 60)).padStart(2, '0');
        const mm = String(minutosFin % 60).padStart(2, '0');
        gHoraFin.value = `${hh}:${mm}`;
    }

    async function cargarNiveles() {
        try {
            const respuesta = await fetch('/niveles', { headers: cabeceras });
            niveles = await respuesta.json();
        } catch (err) {
            mostrarAlertaPagina('No se pudieron cargar los niveles.', 'error');
        }
    }

    function actualizarNiveles() {
        const delTipo = niveles.filter(n => n.tipo === gTipo.value);
        llenarSelect(gNivel, 'Selecciona el nivel', delTipo, n => `${n.clave} · ${n.nombre}`);
    }

    function actualizarSubperiodos() {
        const externo = gTipo.value === 'externo';
        document.getElementById('campoSubperiodo').hidden = !externo;

        if (!externo) {
            gSubperiodo.innerHTML = '';
            return;
        }

        const anterior = gSubperiodo.value;
        const periodo = periodos.find(p => String(p.id) === gPeriodo.value);
        const subperiodos = periodo ? periodo.subperiodos : [];

        llenarSelect(gSubperiodo, 'Selecciona el subperiodo', subperiodos, s => {
            const concluido = s.concluido_at ? ' (concluido)' : '';
            return `Externos ${s.numero} · ${fechaCorta(s.fecha_inicio)} - ${fechaCorta(s.fecha_fin)}${concluido}`;
        });

        Array.from(gSubperiodo.options).forEach(opcion => {
            const sub = subperiodos.find(s => String(s.id) === opcion.value);
            if (sub && sub.concluido_at) opcion.disabled = true;
        });

        gSubperiodo.value = anterior;
        if (gSubperiodo.value !== anterior) {
            gSubperiodo.value = '';
        }
    }

    function llenarSalones() {
        const lista = document.getElementById('listaSalones');
        lista.innerHTML = '';

        [...new Set(['CLE1', 'CLE2', 'CLE3', ...grupos.map(g => g.salon)])].forEach(s => {
            const opcion = document.createElement('option');
            opcion.value = s;
            lista.appendChild(opcion);
        });
    }

    async function actualizarDocentes() {
        const anterior = gDocente.value;
        let url = '/docentes';

        if (gPeriodo.value && gHoraInicio.value && gHoraFin.value) {
            url += `?periodo_id=${gPeriodo.value}&hora_inicio=${gHoraInicio.value}&hora_fin=${gHoraFin.value}`;

            if (gTipo.value === 'externo' && gSubperiodo.value) {
                url += `&subperiodo_id=${gSubperiodo.value}`;
            }
        }

        const respuesta = await fetch(url, { headers: cabeceras });
        const docentes = await respuesta.json();

        llenarSelect(gDocente, 'Sin asignar', docentes, d => d.name);

        gDocente.value = anterior;
        if (gDocente.value !== anterior) {
            gDocente.value = '';
        }
    }

    function abrirVentana(g) {
        if (esConsulta) return;

        grupoEditando = g;
        document.getElementById('formGrupo').reset();
        ocultarBanner(document.getElementById('alertaModalGrupo'));
        document.getElementById('tituloVentana').textContent = g ? 'Editar grupo' : 'Agregar grupo';

        llenarSelect(gPeriodo, 'Selecciona el periodo', g ? periodos : periodos.filter(p => !p.concluido_at), p => p.nombre);
        llenarSalones();

        if (g) {
            gPeriodo.value = g.periodo_id;
            gTipo.value = g.tipo;
            actualizarNiveles();
            actualizarSubperiodos();
            gSubperiodo.value = g.subperiodo_id || '';
            gNivel.value = g.nivel_id;
            llenarHoras(g.hora_inicio.slice(0, 5), g.hora_fin.slice(0, 5));
            gSalon.value = g.salon;
            gCupo.value = g.cupo;
        } else {
            gPeriodo.value = filtroPeriodo.value;
            gTipo.value = filtroTipo.value || 'interno';
            actualizarNiveles();
            actualizarSubperiodos();
            llenarHoras();
            gCupo.value = 30;
            actualizarDocentes();
        }

        gPeriodo.disabled = !!g;
        gTipo.disabled = !!g;
        gSubperiodo.disabled = !!g;
        gNivel.disabled = !!g;
        document.getElementById('campoDocente').hidden = !!g;

        ventana.showModal();
    }

    acciones.editar = g => abrirVentana(g);

    document.getElementById('abrirAgregar')?.addEventListener('click', () => abrirVentana(null));
    document.getElementById('cerrarGrupo').addEventListener('click', () => ventana.close());
    document.getElementById('cancelarGrupo').addEventListener('click', () => ventana.close());

    gTipo.addEventListener('change', () => {
        llenarHoras();
        calcularHoraFin();
        actualizarNiveles();
        actualizarSubperiodos();
        actualizarDocentes();
    });

    gPeriodo.addEventListener('change', () => {
        actualizarSubperiodos();
        actualizarDocentes();
    });

    gSubperiodo.addEventListener('change', actualizarDocentes);

    gHoraInicio.addEventListener('change', () => {
        calcularHoraFin();
        actualizarDocentes();
    });

    gHoraFin.addEventListener('change', actualizarDocentes);

    document.getElementById('guardarGrupo').addEventListener('click', async () => {
        if (esConsulta) return;

        if (!grupoEditando) {
            if (!gPeriodo.value) {
                mostrarAlertaModalGrupo('Por favor, seleccione el periodo.', 'error');
                return;
            }
            if (gTipo.value === 'externo' && !gSubperiodo.value) {
                mostrarAlertaModalGrupo('Por favor, seleccione el subperiodo.', 'error');
                return;
            }
            if (!gNivel.value) {
                mostrarAlertaModalGrupo('Por favor, seleccione el nivel.', 'error');
                return;
            }
        }
        if (!gHoraInicio.value || !gHoraFin.value) {
            mostrarAlertaModalGrupo('Por favor, especifique la hora de inicio y de fin.', 'error');
            return;
        }
        if (!gSalon.value.trim()) {
            mostrarAlertaModalGrupo('Por favor, especifique el salón.', 'error');
            return;
        }
        if (!gCupo.value) {
            mostrarAlertaModalGrupo('Por favor, especifique el cupo.', 'error');
            return;
        }

        let url = '/grupos';
        let metodo = 'POST';
        let datos = {
            salon: gSalon.value,
            hora_inicio: gHoraInicio.value,
            hora_fin: gHoraFin.value,
            cupo: gCupo.value
        };

        if (grupoEditando) {
            url = `/grupos/${grupoEditando.id}/datos`;
            metodo = 'PUT';
        } else {
            datos.periodo_id = gPeriodo.value;
            datos.nivel_id = gNivel.value;
            datos.subperiodo_id = gTipo.value === 'externo' ? (gSubperiodo.value || null) : null;
            datos.docente_id = gDocente.value || null;
        }

        try {
            const respuesta = await fetch(url, {
                method: metodo,
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify(datos)
            });

            const resultado = await respuesta.json();

            if (respuesta.ok) {
                if (!grupoEditando) {
                    filtroPeriodo.value = gPeriodo.value;
                    filtroSubperiodo.value = '';
                    if (filtroTipo.value && filtroTipo.value !== gTipo.value) {
                        filtroTipo.value = '';
                    }
                }

                ventana.close();
                grupoEditando = null;
                mostrarAlertaPagina(resultado.message || 'Grupo guardado correctamente.', 'exito');
                cargarGrupos();
            } else {
                mostrarAlertaModalGrupo(extraerMensajeError(resultado, 'No se pudo guardar.'), 'error');
            }
        } catch (err) {
            mostrarAlertaModalGrupo('Error de conexión al guardar el grupo.', 'error');
        }
    });

    cargarNiveles();

    const ventanaDocente = document.getElementById('ventanaDocente');
    const selDocente = document.getElementById('selDocente');
    let grupoDocente = null;

    async function abrirDocente(g) {
        if (esConsulta) return;

        grupoDocente = g;
        ocultarBanner(document.getElementById('alertaModalDocente'));

        const datos = ventanaDocente.querySelectorAll('.resumen b');
        datos[0].textContent = `${g.clave} · ${g.nivel}`;
        datos[1].textContent = `${a12(g.hora_inicio)} - ${a12(g.hora_fin)}`;
        datos[2].textContent = g.salon;
        datos[3].textContent = g.subperiodo_numero ? `${g.periodo} · Externos ${g.subperiodo_numero}` : g.periodo;

        let url = `/docentes?periodo_id=${g.periodo_id}&hora_inicio=${g.hora_inicio.slice(0, 5)}&hora_fin=${g.hora_fin.slice(0, 5)}&grupo_id=${g.id}`;
        if (g.subperiodo_id) {
            url += `&subperiodo_id=${g.subperiodo_id}`;
        }

        const respuesta = await fetch(url, { headers: cabeceras });
        const docentes = await respuesta.json();

        llenarSelect(selDocente, 'Selecciona un docente', docentes, d => d.name);
        selDocente.value = g.docente_id || '';

        document.getElementById('quitarDocente').hidden = !g.docente_id;

        ventanaDocente.showModal();
    }

    async function enviarDocente(docenteId) {
        if (esConsulta) return;

        ocultarBanner(document.getElementById('alertaModalDocente'));

        try {
            const respuesta = await fetch(`/grupos/${grupoDocente.id}`, {
                method: 'PUT',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ docente_id: docenteId })
            });

            const resultado = await respuesta.json();

            if (respuesta.ok) {
                ventanaDocente.close();
                grupoDocente = null;
                mostrarAlertaPagina(resultado.message || 'Docente actualizado correctamente.', 'exito');
                cargarGrupos();
            } else {
                mostrarAlertaModalDocente(extraerMensajeError(resultado, 'No se pudo guardar.'), 'error');
            }
        } catch (err) {
            mostrarAlertaModalDocente('Error de conexión al asignar docente.', 'error');
        }
    }

    acciones.docente = g => abrirDocente(g);

    document.getElementById('cerrarDocente').addEventListener('click', () => ventanaDocente.close());
    document.getElementById('cancelarDocente').addEventListener('click', () => ventanaDocente.close());
    document.getElementById('quitarDocente').addEventListener('click', () => enviarDocente(null));

    document.getElementById('guardarDocente').addEventListener('click', () => {
        if (esConsulta) return;

        if (!selDocente.value) {
            mostrarAlertaModalDocente('Selecciona un docente, o usa "Quitar docente".', 'error');
            return;
        }

        enviarDocente(selDocente.value);
    });

    acciones.estado = async g => {
        if (esConsulta) return;

        if (g.activo) {
            const detalle = Number(g.registrados) > 0
                ? `Vas a desactivar el grupo ${g.clave} de ${a12(g.hora_inicio)} (salón ${g.salon}). Tiene ${g.registrados} inscritos: se quedan en el grupo, pero ya no recibirá inscripciones nuevas.`
                : `Vas a desactivar el grupo ${g.clave} de ${a12(g.hora_inicio)} (salón ${g.salon}).`;

            const confirmacion = await Swal.fire({
                title: '¿Estás seguro que quieres desactivar esto?',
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
            const respuesta = await fetch(`/grupos/${g.id}/activo`, { method: 'PATCH', headers: cabeceras });
            const resultado = await respuesta.json();

            if (respuesta.ok) {
                mostrarAlertaPagina(
                    resultado.message || `Grupo ${g.activo ? 'desactivado' : 'activado'} correctamente.`,
                    'exito'
                );
                cargarGrupos();
            } else {
                mostrarAlertaPagina(extraerMensajeError(resultado, 'No se pudo cambiar el estado.'), 'error');
            }
        } catch (err) {
            mostrarAlertaPagina('Error de conexión al cambiar el estado del grupo.', 'error');
        }
    };
</script>
<script src="/front/login/sesion.js"></script>
</body>
</html>