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
    <form id="formGrupo">
        <div class="ventana-titulo">
            <h2 id="tituloVentana">Agregar grupo</h2>
            <button type="button" class="btn-icono cerrar" id="cerrarGrupo" title="Cerrar"><i class="bi bi-x-lg"></i></button>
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
                <input class="input" type="time" id="gHoraInicio">
            </div>
            <div class="campo">
                <label for="gHoraFin">Hora fin</label>
                <input class="input" type="time" id="gHoraFin">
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
    <form>
        <div class="ventana-titulo">
            <h2>Asignar docente</h2>
            <button type="button" class="btn-icono cerrar" id="cerrarDocente" title="Cerrar"><i class="bi bi-x-lg"></i></button>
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

        <p id="errorDocente" hidden style="margin: 12px 0 0; padding: 12px 16px; border-radius: 8px; background: #fcefee; color: #8a2f22;"></p>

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
    let grupos = [];
    let periodos = [];

    // Cada botón de la tabla llama a la función que se registre aquí con su nombre
    const acciones = {};

    // Convierte 13:30 (o 13:30:00) en 1:30 PM
    function a12(texto) {
        const [h, m] = texto.slice(0, 5).split(':').map(Number);
        const sufijo = h >= 12 ? 'PM' : 'AM';
        const h12 = h % 12 === 0 ? 12 : h % 12;
        return `${h12}:${String(m).padStart(2, '0')} ${sufijo}`;
    }

    // Convierte 2027-02-01 en 01/02
    function fechaCorta(texto) {
        const [, mes, dia] = texto.slice(0, 10).split('-');
        return `${dia}/${mes}`;
    }

    // Llena un select con opciones (sin usar innerHTML)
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

    // Botón con icono de una fila; guarda qué acción hace y de qué grupo es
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

    // Celda de inscritos: "1 / 30" y, si aplica, "Lleno" o "Casi lleno"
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

    // Pinta la tabla según periodo, tipo, subperiodo y buscador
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
                boton('lista', g.id, 'bi-list-ul', 'Lista de inscritos'),
                boton('estado', g.id, 'bi-power', tituloEstado)
            );
            celdaAcciones.appendChild(grupoBotones);

            fila.append(celdaGrupo, celdaSubperiodo, celdaHorario, celdaAula, celdaDocente, celdaInscritos(g), celdaAcciones);
            cuerpo.appendChild(fila);
        });

        const sinDocente = visibles.filter(g => g.activo && !g.docente_id).length;
        document.getElementById('contadorGrupos').textContent = `${visibles.length} grupos · ${sinDocente} sin docente`;
    }


    // Un solo escuchador para todos los botones de la tabla
    document.getElementById('tablaGrupos').addEventListener('click', e => {
        const clic = e.target.closest('button[data-accion]');
        if (!clic) return;

        const grupo = grupos.find(g => String(g.id) === clic.dataset.id);
        const accion = acciones[clic.dataset.accion];

        if (grupo && accion) {
            accion(grupo);
        }
    });

    async function cargarGrupos() {
        const respuesta = await fetch('/grupos', { headers: cabeceras });
        grupos = await respuesta.json();
        pintarTabla();
    }

    // Carga inicial: periodos (filtro) y grupos (tabla)
    async function iniciar() {
        const respuesta = await fetch('/periodos', { headers: cabeceras });
        periodos = await respuesta.json();

        llenarSelect(filtroPeriodo, 'Periodo', periodos, p => p.nombre);
        if (periodos.length) {
            filtroPeriodo.value = periodos[0].id; // el más reciente
        }

        await cargarGrupos();
    }

    iniciar();

    filtroPeriodo.addEventListener('change', pintarTabla);
    filtroTipo.addEventListener('change', pintarTabla);
    filtroSubperiodo.addEventListener('change', pintarTabla);
    buscar.addEventListener('input', pintarTabla);

    // ---------- Agregar y editar grupo ----------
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

    async function cargarNiveles() {
        const respuesta = await fetch('/niveles', { headers: cabeceras });
        niveles = await respuesta.json();
    }

    // Solo los niveles del tipo elegido
    function actualizarNiveles() {
        const delTipo = niveles.filter(n => n.tipo === gTipo.value);
        llenarSelect(gNivel, 'Selecciona el nivel', delTipo, n => `${n.clave} · ${n.nombre}`);
    }

    // Solo los grupos externos llevan subperiodo: se muestran los del periodo elegido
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

        // Un subperiodo concluido no recibe grupos nuevos
        Array.from(gSubperiodo.options).forEach(opcion => {
            const sub = subperiodos.find(s => String(s.id) === opcion.value);
            if (sub && sub.concluido_at) opcion.disabled = true;
        });

        gSubperiodo.value = anterior;
        if (gSubperiodo.value !== anterior) {
            gSubperiodo.value = '';
        }
    }

    // Sugerencias de salón: los de siempre y los que ya existen
    function llenarSalones() {
        const lista = document.getElementById('listaSalones');
        lista.innerHTML = '';

        [...new Set(['CLE1', 'CLE2', 'CLE3', ...grupos.map(g => g.salon)])].forEach(s => {
            const opcion = document.createElement('option');
            opcion.value = s;
            lista.appendChild(opcion);
        });
    }

    // Docentes libres a la hora elegida (si todavía no hay horas, salen todos)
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

        // Si el docente que estaba elegido ya no está libre, vuelve a "Sin asignar"
        gDocente.value = anterior;
        if (gDocente.value !== anterior) {
            gDocente.value = '';
        }
    }

    // Abre el modal vacío (Agregar) o con los datos del grupo (Editar)
    function abrirVentana(g) {
        grupoEditando = g;
        document.getElementById('formGrupo').reset();
        document.getElementById('tituloVentana').textContent = g ? 'Editar grupo' : 'Agregar grupo';

        // Para agregar solo salen los periodos que siguen abiertos
        llenarSelect(gPeriodo, 'Selecciona el periodo', g ? periodos : periodos.filter(p => !p.concluido_at), p => p.nombre);
        llenarSalones();

        if (g) {
            gPeriodo.value = g.periodo_id;
            gTipo.value = g.tipo;
            actualizarNiveles();
            actualizarSubperiodos();
            gSubperiodo.value = g.subperiodo_id || '';
            gNivel.value = g.nivel_id;
            gHoraInicio.value = g.hora_inicio.slice(0, 5);
            gHoraFin.value = g.hora_fin.slice(0, 5);
            gSalon.value = g.salon;
            gCupo.value = g.cupo;
        } else {
            gPeriodo.value = filtroPeriodo.value;
            gTipo.value = filtroTipo.value || 'interno';
            actualizarNiveles();
            actualizarSubperiodos();
            gCupo.value = 30;
            actualizarDocentes();
        }

        // Al editar no se cambian el periodo, el tipo, el subperiodo ni el nivel, para no mover alumnos ya inscritos
        gPeriodo.disabled = !!g;
        gTipo.disabled = !!g;
        gSubperiodo.disabled = !!g;
        gNivel.disabled = !!g;
        document.getElementById('campoDocente').hidden = !!g;

        ventana.showModal();
    }

    acciones.editar = g => abrirVentana(g);

    document.getElementById('abrirAgregar').addEventListener('click', () => abrirVentana(null));
    document.getElementById('cerrarGrupo').addEventListener('click', () => ventana.close());
    document.getElementById('cancelarGrupo').addEventListener('click', () => ventana.close());

    gTipo.addEventListener('change', () => {
        actualizarNiveles();
        actualizarSubperiodos();
        actualizarDocentes();
    });
    gPeriodo.addEventListener('change', () => {
        actualizarSubperiodos();
        actualizarDocentes();
    });
    gSubperiodo.addEventListener('change', actualizarDocentes);
    gHoraInicio.addEventListener('change', actualizarDocentes);
    gHoraFin.addEventListener('change', actualizarDocentes);

    // Guardar: crea o edita según el caso
    document.getElementById('guardarGrupo').addEventListener('click', async () => {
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

        const respuesta = await fetch(url, {
            method: metodo,
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify(datos)
        });

        if (respuesta.ok) {
            // Que el grupo nuevo se vea en la tabla
            if (!grupoEditando) {
                filtroPeriodo.value = gPeriodo.value;
                filtroSubperiodo.value = '';
                if (filtroTipo.value && filtroTipo.value !== gTipo.value) {
                    filtroTipo.value = '';
                }
            }

            ventana.close();
            grupoEditando = null;
            cargarGrupos();
        } else {
            const error = await respuesta.json();
            const lista = error.errors ? Object.values(error.errors).flat().join('\n') : error.message;
            alert(lista || 'No se pudo guardar');
        }
    });

    cargarNiveles();

    // ---------- Asignar docente ----------
    const ventanaDocente = document.getElementById('ventanaDocente');
    const selDocente = document.getElementById('selDocente');
    const errorDocente = document.getElementById('errorDocente');
    let grupoDocente = null;

    // Muestra (o esconde, si va vacío) el error dentro del modal
    function mostrarError(texto) {
        if (texto) {
            errorDocente.textContent = texto;
            errorDocente.hidden = false;
        } else {
            errorDocente.hidden = true;
        }
    }

    // Abre el modal con los datos del grupo y los docentes libres a esa hora
    async function abrirDocente(g) {
        grupoDocente = g;
        mostrarError('');

        const datos = ventanaDocente.querySelectorAll('.resumen b');
        datos[0].textContent = `${g.clave} · ${g.nivel}`;
        datos[1].textContent = `${a12(g.hora_inicio)} - ${a12(g.hora_fin)}`;
        datos[2].textContent = g.salon;
        datos[3].textContent = g.subperiodo_numero ? `${g.periodo} · Externos ${g.subperiodo_numero}` : g.periodo;

        // Se manda el id del grupo para que su propio docente siga apareciendo en la lista
        let url = `/docentes?periodo_id=${g.periodo_id}&hora_inicio=${g.hora_inicio.slice(0, 5)}&hora_fin=${g.hora_fin.slice(0, 5)}&grupo_id=${g.id}`;
        if (g.subperiodo_id) {
            url += `&subperiodo_id=${g.subperiodo_id}`;
        }

        const respuesta = await fetch(url, { headers: cabeceras });
        const docentes = await respuesta.json();

        llenarSelect(selDocente, 'Selecciona un docente', docentes, d => d.name);
        selDocente.value = g.docente_id || '';

        // "Quitar docente" solo tiene sentido si el grupo ya tiene uno
        document.getElementById('quitarDocente').hidden = !g.docente_id;

        ventanaDocente.showModal();
    }

    // Asigna el docente (o lo quita, si va null)
    async function enviarDocente(docenteId) {
        mostrarError('');

        const respuesta = await fetch(`/grupos/${grupoDocente.id}`, {
            method: 'PUT',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ docente_id: docenteId })
        });

        if (respuesta.ok) {
            ventanaDocente.close();
            grupoDocente = null;
            cargarGrupos();
        } else {
            const error = await respuesta.json();
            const lista = error.errors ? Object.values(error.errors).flat().join('\n') : error.message;
            mostrarError(lista || 'No se pudo guardar');
        }
    }

    acciones.docente = g => abrirDocente(g);

    document.getElementById('cerrarDocente').addEventListener('click', () => ventanaDocente.close());
    document.getElementById('cancelarDocente').addEventListener('click', () => ventanaDocente.close());
    document.getElementById('quitarDocente').addEventListener('click', () => enviarDocente(null));

    document.getElementById('guardarDocente').addEventListener('click', () => {
        if (!selDocente.value) {
            mostrarError('Selecciona un docente, o usa "Quitar docente".');
            return;
        }

        enviarDocente(selDocente.value);
    });

    // ---------- Activar o desactivar ----------
    acciones.estado = async g => {
        let accion = 'desactivar';
        if (!g.activo) {
            accion = 'activar';
        }

        let aviso = `¿Quieres ${accion} el grupo ${g.clave} de ${a12(g.hora_inicio)} (salón ${g.salon})?`;
        if (g.activo && Number(g.registrados) > 0) {
            aviso += `\n\nTiene ${g.registrados} inscritos: se quedan en el grupo, pero ya no recibirá inscripciones nuevas.`;
        }

        if (!confirm(aviso)) return;

        const respuesta = await fetch(`/grupos/${g.id}/activo`, { method: 'PATCH', headers: cabeceras });

        if (respuesta.ok) {
            cargarGrupos();
        } else {
            const error = await respuesta.json();
            alert(error.message || 'No se pudo cambiar el estado');
        }
    };
</script>
<script src="/front/login/sesion.js"></script>
</body>
</html>