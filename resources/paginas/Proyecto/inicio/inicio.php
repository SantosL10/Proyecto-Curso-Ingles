<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio</title>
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
        <a href="inicio.php" class="activo"><i class="bi bi-house-heart"></i>Inicio</a>
        <a href="../Inscripciones/inscripciones.php"><i class="bi bi-journal-text"></i>Inscripciones</a>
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
            <img src="/front/img/logo_its.png" alt="Logo ITSCC">
            <h1>Instituto Tecnológico Superior de Ciudad Constitución</h1>
            <div class="usuario"><span id="nombreUsuario"></span><div class="avatar"><i class="bi bi-person"></i></div></div>
        </header>

        <div class="herramientas">
            <div class="buscador"><i class="bi bi-search"></i><input class="input" type="search" id="filtroBuscar" placeholder="Buscar nombre o correo del alumno"></div>
            <select class="select" id="filtroNivel" aria-label="Nivel"><option value="">Todos</option><option value="Terminó">Completado</option></select>
            <select class="select" id="filtroInscripcion" aria-label="Inscripción">
                <option value="">Inscripción</option>
                <option value="No inscrito">No inscrito</option>
                <option value="Pendiente">Pendiente</option>
                <option value="Aceptada">Aceptada</option>
            </select>
        </div>

        <section class="tarjeta">
            <div class="tarjeta-titulo">
                <h2 id="tituloTabla">Alumnos internos</h2>
                <div class="pestanas" role="tablist">
                    <button class="activo" data-ver="internos">Internos</button>
                    <button data-ver="externos">Externos</button>
                </div>
            </div>

            <div id="internos">
            <div class="tabla-caja">
                <table class="tabla acciones-fijas">
                    <thead><tr><th>Nombre</th><th>Correo</th><th>Nivel a cursar</th><th>Inscripción</th><th class="centro">Acción</th></tr></thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
            </div>

            <div id="externos" hidden>
            <div class="tabla-caja">
                <table class="tabla acciones-fijas">
                    <thead><tr><th>Nombre</th><th>Correo</th><th>Nivel a cursar</th><th>Inscripción</th><th class="centro">Acción</th></tr></thead>
                    <tbody>
                    </tbody>
                </table>
            </div>
            </div>
        </section>
    </main>
</div>

<!--
     ASIGNAR NIVEL
-->
<dialog class="ventana" id="ventanaNivel">
    <form>
        <div class="ventana-titulo">
            <h2><i class="bi bi-bar-chart-steps"></i> Asignar nivel</h2>
            <button type="button" class="btn-icono cerrar" data-cerrar title="Cerrar"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="resumen">
            <div><span>Alumno</span><b id="alumnoElegido"></b></div>
            <div><span>Último nivel acreditado</span><b id="ultimoNivel"></b></div>
        </div>

        <div class="campo">
            <label for="selNivelAsignar">Nivel que va a cursar</label>
            <select class="select" id="selNivelAsignar"></select>
        </div>

        <div class="campo">
            <label for="selOrigen">Origen</label>
            <select class="select" id="selOrigen">
                <option value="examen">Examen de colocación</option>
                <option value="carga_inicial">Carga inicial (historial)</option>
            </select>
        </div>

        <p id="avisoCambio" hidden style="margin: 12px 0 0;">
            <i class="bi bi-info-circle"></i> <span></span>
        </p>

        <div class="form-botones">
            <button type="button" class="btn btn-borde" data-cerrar>Cancelar</button>
            <button type="button" class="btn btn-verde" id="confirmarNivel"><i class="bi bi-check2"></i> Asignar</button>
        </div>
    </form>
</dialog>

<script>
    // Cambiar entre alumnos Internos y Externos
    document.querySelectorAll('.pestanas button').forEach(b => b.addEventListener('click', () => {
        document.querySelectorAll('.pestanas button').forEach(x => x.classList.toggle('activo', x === b));
        ['internos', 'externos'].forEach(id => document.getElementById(id).hidden = id !== b.dataset.ver);
        document.getElementById('tituloTabla').textContent = 'Alumnos ' + (b.dataset.ver === 'internos' ? 'internos' : 'externos');
    }));

    const cabeceras = { 'Accept': 'application/json' };
    const mayuscula = (t) => t.charAt(0).toUpperCase() + t.slice(1);

    // Convierte 2027-02-01 en 01/02/2027
    function formatoFecha(texto) {
        const [anio, mes, dia] = texto.slice(0, 10).split('-');
        return `${dia}/${mes}/${anio}`;
    }

    // ---------- Lista de alumnos y filtros ----------
    const filtroBuscar = document.getElementById('filtroBuscar');
    const filtroNivel = document.getElementById('filtroNivel');
    const filtroInscripcion = document.getElementById('filtroInscripcion');
    let todosAlumnos = [];
    let nivelesTodos = [];

    // Agrega una fila; el botón de asignar nivel queda apagado si el alumno ya está inscrito
    function agregarFila(cuerpo, textos, alumno) {
        const fila = document.createElement('tr');

        textos.forEach(texto => {
            const celda = document.createElement('td');
            celda.textContent = texto;
            fila.appendChild(celda);
        });

        const acciones = document.createElement('td');
        acciones.className = 'centro';

        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'btn-icono';
        boton.innerHTML = '<i class="bi bi-bar-chart-steps"></i>';

        if (!alumno.puede_asignar_nivel) {
            // Ya inscrito, o fuera del plazo: el botón queda apagado y explica el motivo
            boton.disabled = true;
            boton.title = alumno.motivo_bloqueo;
            boton.style.opacity = '0.35';
            boton.style.cursor = 'not-allowed';
        } else {
            boton.title = 'Asignar nivel';
            boton.addEventListener('click', () => abrirNivel(alumno));
        }

        acciones.appendChild(boton);
        fila.appendChild(acciones);
        cuerpo.appendChild(fila);
    }

    // Dibuja las dos tablas con los alumnos que pasan los filtros
    function pintarTablas() {
        const texto = filtroBuscar.value.trim().toLowerCase();

        const cuerpoInternos = document.querySelector('#internos tbody');
        const cuerpoExternos = document.querySelector('#externos tbody');
        cuerpoInternos.innerHTML = '';
        cuerpoExternos.innerHTML = '';

        todosAlumnos.forEach(a => {
            const nivel = a.nivel_actual;
            const inscripcion = a.inscripcion ? mayuscula(a.inscripcion) : 'No inscrito';

            if (texto && !a.nombre.toLowerCase().includes(texto) && !a.correo.toLowerCase().includes(texto)) return;
            if (filtroNivel.value && nivel !== filtroNivel.value) return;
            if (filtroInscripcion.value && inscripcion !== filtroInscripcion.value) return;

            const cuerpo = a.tipo === 'interno' ? cuerpoInternos : cuerpoExternos;
            agregarFila(cuerpo, [a.nombre, a.correo, nivel, inscripcion], a);
        });
    }

    // Trae todos los alumnos y dibuja las tablas
    async function cargarAlumnos() {
        const respuesta = await fetch('/alumnos', { headers: cabeceras });
        todosAlumnos = await respuesta.json();
        pintarTablas();
    }

    // Trae los niveles: llenan el filtro de Nivel y la ventana de asignar
    async function cargarNiveles() {
        const respuesta = await fetch('/niveles', { headers: cabeceras });
        nivelesTodos = await respuesta.json();

        nivelesTodos.sort((a, b) => {
            if (a.tipo !== b.tipo) return a.tipo === 'interno' ? -1 : 1;
            return a.orden - b.orden;
        });

        nivelesTodos.forEach(n => {
            const opcion = document.createElement('option');
            opcion.value = `${n.clave} · ${n.nombre}`;
            opcion.textContent = opcion.value;
            filtroNivel.appendChild(opcion);
        });
    }

    filtroBuscar.addEventListener('input', pintarTablas);
    [filtroNivel, filtroInscripcion].forEach(s => s.addEventListener('change', pintarTablas));

    // ---------- Asignar nivel ----------
    const ventanaNivel = document.getElementById('ventanaNivel');
    const selNivelAsignar = document.getElementById('selNivelAsignar');
    const selOrigen = document.getElementById('selOrigen');
    let alumnoElegido = null;

    // Abre la ventana con el alumno de la fila y los niveles de su tipo
    // Abre la ventana con el alumno de la fila y los niveles de su tipo
    function abrirNivel(a) {
        alumnoElegido = a;
        document.getElementById('alumnoElegido').textContent = `${a.nombre} (${a.tipo})`;
        document.getElementById('ultimoNivel').textContent = a.ultimo_nivel || 'Ninguno';

        // A los internos se les avisa hasta cuándo pueden recibir nivel
        const aviso = document.getElementById('avisoCambio');
        aviso.hidden = !a.asignar_hasta;
        if (a.asignar_hasta) {
            aviso.querySelector('span').textContent =
                `Se puede asignar nivel a los internos hasta el ${formatoFecha(a.asignar_hasta)} (2 semanas desde que abrió su inscripción).`;
        }

        selNivelAsignar.innerHTML = '';
        nivelesTodos
            .filter(n => n.tipo === a.tipo)
            .forEach(n => {
                const opcion = document.createElement('option');
                opcion.value = n.id;
                opcion.textContent = `${n.clave} · ${n.nombre}`;
                selNivelAsignar.appendChild(opcion);
            });

        selOrigen.value = 'examen';
        ventanaNivel.showModal();
    }

    // Confirmar: acredita los niveles anteriores al elegido
    document.getElementById('confirmarNivel').addEventListener('click', async () => {
        if (!alumnoElegido) return;

        const respuesta = await fetch(`/alumnos/${alumnoElegido.id}/nivel`, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ nivel_id: selNivelAsignar.value, origen: selOrigen.value })
        });

        const resultado = await respuesta.json();

        if (respuesta.ok) {
            alert(resultado.message);
            ventanaNivel.close();
            alumnoElegido = null;
            cargarAlumnos();
        } else {
            const lista = resultado.errors ? Object.values(resultado.errors).flat().join('\n') : resultado.message;
            alert(lista || 'No se pudo asignar el nivel');
        }
    });

    // ---------- Cerrar ventanas ----------
    document.addEventListener('click', e => {
        const cerrar = e.target.closest('[data-cerrar]');
        if (cerrar) cerrar.closest('dialog').close();
    });

    cargarNiveles();
    cargarAlumnos();
</script>
<script src="/front/login/sesion.js"></script>
</body>
</html>