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
            <a href="../Configuraciones/horarios.php"><i class="bi bi-clock"></i>Horarios</a>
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

        <!--
            FECHAS DE INSCRIPCIÓN
         -->
        <section class="tarjeta">
            <div class="tarjeta-titulo">
                <h2>Control de inscripción</h2>
                <div class="selector-periodo">
                    <label for="selPeriodo">Periodo:</label>
                    <select class="select" id="selPeriodo" aria-label="Periodo"></select>
                </div>
            </div>

            <form>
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
                        <h3><span class="chip externo">Externos</span> Registros externos</h3>
                        <div class="form-rejilla">
                            <div class="campo">
                                <label for="externosDe">Fecha de</label>
                                <input class="input" type="date" id="externosDe">
                            </div>
                            <div class="campo">
                                <label for="externosA">Fecha a</label>
                                <input class="input" type="date" id="externosA">
                            </div>
                        </div>
                        <p style="margin: 12px 0 0;">Estado: <b id="estadoExternos">-</b></p>

                    </div>
                </div>

                <p style="margin: 12px 0 0;"><i class="bi bi-info-circle"></i> Fuera de estas fechas el sistema no permite inscribirse. Sin fechas, la inscripción queda cerrada.</p>

                <div class="form-botones">
                    <button type="button" class="btn btn-verde" id="guardarFechas"><i class="bi bi-check2"></i> Guardar fechas</button>
                </div>
            </form>
        </section>

        <!--
           SOLICITUDES DE INSCRIPCIÓN
        -->
        <div class="herramientas espacio-arriba">
            <div class="buscador"><i class="bi bi-search"></i><input class="input" type="search" placeholder="Buscar nombre del alumno"></div>
            <select class="select" aria-label="Nivel"><option>Nivel</option></select>
            <select class="select" aria-label="Horario"><option>Horario</option></select>
            <select class="select" aria-label="Estado"><option>Estado</option></select>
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
                <table class="tabla acciones-fijas">
                    <thead><tr><th>No. Control</th><th>Nombre</th><th>Carrera</th><th>Sem.</th>
                    <th>Nivel</th><th>Horario</th><th>Fecha</th><th>Estado</th><th class="centro">Acciones</th></tr></thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
            </div>

            <div id="externos" hidden>
            <div class="tabla-caja">
                <table class="tabla acciones-fijas">
                    <thead><tr><th>Nombre</th><th>Ref. Pago</th><th>Nivel</th><th>Horario</th>
                    <th>Fecha</th><th>Estado</th><th class="centro">Acciones</th></tr></thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
            </div>
        </section>
    </main>
</div>

<!-- 
     ACEPTAR INSCRIPCIÓN
-->
<dialog class="ventana" id="ventanaAceptar">
    <form>
        <div class="ventana-titulo">
            <h2><i class="bi bi-person-check"></i> Aceptar inscripción</h2>
            <button type="button" class="btn-icono cerrar" data-cerrar title="Cerrar"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="resumen">
            <div><span>Alumno</span><b></b></div>
            <div><span>Nivel solicitado</span><b></b></div>
            <div><span>Horario solicitado</span><b></b></div>
        </div>

        <div class="campo">
            <label for="grupo">Grupo</label>
            <select class="select" id="grupo"><option>Selecciona el grupo</option></select>
            <small class="ayuda">Solo aparecen los grupos del mismo nivel y tipo que todavía tienen cupo.</small>
        </div>
        <div class="form-botones">
            <button type="button" class="btn btn-rosa" data-cerrar><i class="bi bi-x-lg"></i> Cancelar</button>
            <button type="button" class="btn btn-verde" id="confirmarAceptar"><i class="bi bi-check2"></i> Aceptar en este grupo</button>
        </div>
    </form>
</dialog>

<!-- 
     RECHAZAR INSCRIPCIÓN 
-->
<dialog class="ventana" id="ventanaRechazar">
    <form>
        <div class="ventana-titulo">
            <h2><i class="bi bi-person-x"></i> Rechazar inscripción</h2>
            <button type="button" class="btn-icono cerrar" data-cerrar title="Cerrar"><i class="bi bi-x-lg"></i></button>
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
            <button type="button" class="btn btn-rosa"><i class="bi bi-x-lg"></i> Rechazar</button>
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

    // Convierte 13:30 (o 13:30:00) en 1:30 PM
    function a12(texto) {
        const [h, m] = texto.slice(0, 5).split(':').map(Number);
        const sufijo = h >= 12 ? 'PM' : 'AM';
        const h12 = h % 12 === 0 ? 12 : h % 12;
        return `${h12}:${String(m).padStart(2, '0')} ${sufijo}`;
    }

    // Convierte 2027-02-01 (con o sin hora) en 01/02/2027
    function formatoFecha(texto) {
        const [anio, mes, dia] = texto.slice(0, 10).split('-');
        return `${dia}/${mes}/${anio}`;
    }

    // Agrega una fila a una tabla; si la solicitud está pendiente, lleva el botón de aceptar
    function agregarFila(cuerpo, textos, inscripcion) {
        const fila = document.createElement('tr');

        textos.forEach(texto => {
            const celda = document.createElement('td');
            celda.textContent = texto;
            fila.appendChild(celda);
        });

        const acciones = document.createElement('td');
        acciones.className = 'centro';

        if (inscripcion.estado === 'pendiente') {
            const grupo = document.createElement('div');
            grupo.style.display = 'flex';
            grupo.style.justifyContent = 'center';
            grupo.style.gap = '8px';

            const botonAceptar = document.createElement('button');
            botonAceptar.type = 'button';
            botonAceptar.className = 'btn-icono';
            botonAceptar.title = 'Aceptar';
            botonAceptar.innerHTML = '<i class="bi bi-person-check"></i>';
            botonAceptar.addEventListener('click', () => abrirAceptar(inscripcion));

            grupo.appendChild(botonAceptar);
            acciones.appendChild(grupo);
        }

        fila.appendChild(acciones);
        cuerpo.appendChild(fila);
    }

    // Trae las solicitudes y llena las dos tablas
    async function cargarInscripciones() {
        const respuesta = await fetch('/inscripciones', { headers: cabeceras });
        const inscripciones = await respuesta.json();

        const cuerpoInternos = document.querySelector('#internos tbody');
        const cuerpoExternos = document.querySelector('#externos tbody');
        cuerpoInternos.innerHTML = '';
        cuerpoExternos.innerHTML = '';

        inscripciones.forEach(i => {
            const nivel = `${i.clave} · ${i.nivel}`;
            const horario = `${a12(i.hora_inicio)} - ${a12(i.hora_fin)}`;

            if (i.tipo === 'interno') {
                agregarFila(cuerpoInternos, [
                    i.numero_control || '-', i.nombre, i.carrera || '-', i.semestre || '-',
                    nivel, horario, formatoFecha(i.fecha), mayuscula(i.estado)
                ], i);
            } else {
                agregarFila(cuerpoExternos, [
                    i.nombre, i.referencia || '-',
                    nivel, horario, formatoFecha(i.fecha), mayuscula(i.estado)
                ], i);
            }
        });
    }

    const ventanaAceptar = document.getElementById('ventanaAceptar');
    const selGrupo = document.getElementById('grupo');
    let inscripcionAceptando = null;

    // Abre la ventana con los datos de la solicitud y los grupos disponibles
    async function abrirAceptar(i) {
        inscripcionAceptando = i;

        const resumen = ventanaAceptar.querySelectorAll('.resumen b');
        resumen[0].textContent = i.nombre;
        resumen[1].textContent = `${i.clave} · ${i.nivel}`;
        resumen[2].textContent = `${a12(i.hora_inicio)} - ${a12(i.hora_fin)} (salón ${i.salon})`;

        const respuesta = await fetch(`/inscripciones/${i.id}/grupos`, { headers: cabeceras });
        const grupos = await respuesta.json();

        selGrupo.innerHTML = '';
        const inicial = document.createElement('option');
        inicial.value = '';
        inicial.textContent = 'Selecciona el grupo';
        selGrupo.appendChild(inicial);

        grupos.forEach(g => {
            const opcion = document.createElement('option');
            opcion.value = g.id;
            opcion.textContent = `${g.salon} · ${a12(g.hora_inicio)} - ${a12(g.hora_fin)} (${g.cupo - g.registrados} lugares)`;
            selGrupo.appendChild(opcion);
        });

        // Viene elegido el grupo donde quedó la solicitud
        selGrupo.value = i.grupo_id;
        ventanaAceptar.showModal();
    }

    // Confirmar: acepta la solicitud en el grupo elegido
    document.getElementById('confirmarAceptar').addEventListener('click', async () => {
        if (!selGrupo.value) {
            alert('Selecciona el grupo');
            return;
        }

        const respuesta = await fetch(`/inscripciones/${inscripcionAceptando.id}/aceptar`, {
            method: 'PUT',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ grupo_id: selGrupo.value })
        });

        if (respuesta.ok) {
            ventanaAceptar.close();
            inscripcionAceptando = null;
            cargarInscripciones();
        } else {
            const error = await respuesta.json();
            const lista = error.errors ? Object.values(error.errors).flat().join('\n') : error.message;
            alert(lista || 'No se pudo aceptar');
        }
    });

    const selPeriodo = document.getElementById('selPeriodo');
    const estadosPeriodo = { proximo: 'Próximo', actual: 'Actual', concluido: 'Concluido' };
    let periodos = [];

    function periodoElegido() {
        return periodos.find(p => String(p.id) === selPeriodo.value);
    }

    // Pone "Abierta" o "Cerrada" en el bloque que corresponda
    function textoEstado(id, abierta) {
        const texto = document.getElementById(id);
        if (abierta) {
            texto.textContent = 'Abierta';
        } else {
            texto.textContent = 'Cerrada';
        }
    }

    // Muestra las fechas y el estado del periodo elegido
    function pintarControl() {
        const p = periodoElegido();
        if (!p) return;

        document.getElementById('internosDe').value = p.insc_internos_inicio || '';
        document.getElementById('internosA').value = p.insc_internos_fin || '';
        document.getElementById('externosDe').value = p.insc_externos_inicio || '';
        document.getElementById('externosA').value = p.insc_externos_fin || '';

        textoEstado('estadoInternos', p.insc_internos_abierta);
        textoEstado('estadoExternos', p.insc_externos_abierta);
    }

    // Trae los periodos, llena el selector y muestra el elegido
    async function cargarControl() {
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
            let elegido = periodos.find(p => p.insc_internos_abierta || p.insc_externos_abierta);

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
    }

    selPeriodo.addEventListener('change', pintarControl);

    // Guardar las 4 fechas del periodo elegido
    document.getElementById('guardarFechas').addEventListener('click', async () => {
        const p = periodoElegido();

        if (!p) {
            alert('Selecciona un periodo');
            return;
        }

        const datos = {
            insc_internos_inicio: document.getElementById('internosDe').value,
            insc_internos_fin: document.getElementById('internosA').value,
            insc_externos_inicio: document.getElementById('externosDe').value,
            insc_externos_fin: document.getElementById('externosA').value
        };

        const respuesta = await fetch(`/periodos/${p.id}/inscripcion`, {
            method: 'PUT',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify(datos)
        });

        if (respuesta.ok) {
            alert('Fechas guardadas.');
            cargarControl();
        } else {
            const error = await respuesta.json();
            const lista = error.errors ? Object.values(error.errors).flat().join('\n') : error.message;
            alert(lista || 'No se pudo guardar');
        }
    });

    cargarControl();

    cargarInscripciones();

    document.addEventListener('click', e => {
        const abrir = e.target.closest('[data-abrir]');
        if (abrir) document.getElementById(abrir.dataset.abrir).showModal();
        const cerrar = e.target.closest('[data-cerrar]');
        if (cerrar) cerrar.closest('dialog').close();
    });

</script>
<script src="/front/login/sesion.js"></script>
</body>
</html>