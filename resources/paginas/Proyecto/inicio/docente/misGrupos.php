<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis grupos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../../login/css/estilos.css">
    <link rel="icon" href="../../../img/logo_its.png">
    <style>
        dialog .alerta-banner {
            position: relative;
            top: auto;
            left: auto;
            transform: none;
            margin: 12px 0 0;
            width: 100%;
            max-width: none;
        }
        .swal2-container {
            z-index: 2000;
        }
    </style>
</head>
<body>
<div class="panel">
    <aside class="menu">
        <div class="menu-nombre">CLE APP</div>
        <a href="misGrupos.php" class="activo"><i class="bi bi-collection"></i>Mis grupos</a>
        <div class="menu-salir"><a href="#" id="cerrarSesion"><i class="bi bi-box-arrow-left"></i>Cerrar sesión</a></div>
    </aside>

    <main class="contenido">
        <header class="encabezado">
            <img src="../../../img/logo_its.png" alt="Logo ITSCC">
            <h1>Instituto Tecnológico Superior de Ciudad Constitución</h1>
            <div class="usuario"><span id="nombreUsuario"></span><div class="avatar"><i class="bi bi-person"></i></div></div>
        </header>

        <!-- Banner de alerta principal de la vista -->
        <div id="alertaPagina" class="alerta-banner" role="alert">
            <i id="alertaPaginaIcono" class="bi bi-exclamation-triangle-fill"></i>
            <span id="alertaPaginaTexto"></span>
        </div>

        <section class="tarjeta">
            <div class="tarjeta-titulo">
                <h2>Mis grupos</h2>
                <span class="contador" id="contadorGrupos"></span>
            </div>

            <div class="tabla-caja">
                <table class="tabla">
                    <thead>
                        <tr>
                            <th>Grupo</th>
                            <th>Periodo</th>
                            <th>Horario</th>
                            <th>Aula</th>
                            <th>Alumnos</th>
                            <th>Con resultado</th>
                            <th class="centro">Acción</th>
                        </tr>
                    </thead>
                    <tbody id="tablaGrupos"></tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<!--
     ALUMNOS DEL GRUPO Y SU RESULTADO
-->
<dialog class="ventana" id="ventanaAlumnos" style="width: min(760px, 94vw); max-width: none;">
    <form>
        <div class="ventana-titulo">
            <h2><i class="bi bi-people"></i> Alumnos del grupo</h2>
            <button type="button" class="btn-icono cerrar" data-cerrar title="Cerrar"><i class="bi bi-x-lg"></i></button>
        </div>

        <!-- Banner de alerta dentro del modal -->
        <div id="alertaModal" class="alerta-banner" role="alert">
            <i id="alertaModalIcono" class="bi bi-exclamation-triangle-fill"></i>
            <span id="alertaModalTexto"></span>
        </div>

        <div class="resumen">
            <div><span>Grupo</span><b></b></div>
            <div><span>Horario</span><b></b></div>
            <div><span>Aula</span><b></b></div>
            <div><span>Periodo</span><b></b></div>
        </div>

        <p id="avisoConcluido" hidden style="margin: 12px 0 0;">
            <i class="bi bi-info-circle"></i> Este periodo ya está concluido: los resultados no se pueden cambiar.
        </p>

        <div class="tabla-caja" id="cajaAlumnos" style="margin-top: 12px;">
            <table class="tabla">
                <thead>
                    <tr>
                        <th>Alumno</th>
                        <th>No. Control / Correo</th>
                        <th>Resultado</th>
                        <th class="centro">Marcar</th>
                    </tr>
                </thead>
                <tbody id="tablaAlumnos"></tbody>
            </table>
        </div>
        <p id="sinAlumnos" hidden style="margin: 12px 0 0;">Este grupo todavía no tiene alumnos aceptados.</p>

        <div class="form-botones">
            <button type="button" class="btn btn-rosa" data-cerrar><i class="bi bi-x-lg"></i> Cerrar</button>
        </div>
    </form>
</dialog>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const cabeceras = { 'Accept': 'application/json' };
    const estadosResultado = { pendiente: 'Pendiente', acreditado: 'Acreditado', no_acreditado: 'No acreditado' };
    const ventana = document.getElementById('ventanaAlumnos');
    const timersBanner = new WeakMap();
    let grupos = [];
    let grupoAbierto = null;

    // ---------- Banners y alertas ----------

    function mostrarAlertaEn(prefijo, mensaje, tipo = 'error') {
        const el = document.getElementById(`alerta${prefijo}`);
        const iconoEl = document.getElementById(`alerta${prefijo}Icono`);
        const textoEl = document.getElementById(`alerta${prefijo}Texto`);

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

    function mostrarAlertaPagina(mensaje, tipo = 'error') {
        mostrarAlertaEn('Pagina', mensaje, tipo);
    }

    function mostrarAlertaModal(mensaje, tipo = 'error') {
        mostrarAlertaEn('Modal', mensaje, tipo);
    }

    function extraerMensajeError(errorData, respaldo) {
        if (errorData && errorData.errors) {
            const primerCampo = Object.keys(errorData.errors)[0];
            if (primerCampo && errorData.errors[primerCampo][0]) {
                return errorData.errors[primerCampo][0];
            }
        }
        return (errorData && (errorData.message || errorData.mensaje)) || respaldo;
    }

    // Muestra el error del servidor, sea de validación o de regla
    async function mostrarError(respuesta, respaldo, destino = 'pagina') {
        try {
            const error = await respuesta.json();
            const mensaje = extraerMensajeError(error, respaldo);
            if (destino === 'modal') {
                mostrarAlertaModal(mensaje, 'error');
            } else {
                mostrarAlertaPagina(mensaje, 'error');
            }
        } catch {
            if (destino === 'modal') {
                mostrarAlertaModal(respaldo, 'error');
            } else {
                mostrarAlertaPagina(respaldo, 'error');
            }
        }
    }

    // Convierte 13:30 (o 13:30:00) en 1:30 PM
    function a12(texto) {
        const [h, m] = texto.slice(0, 5).split(':').map(Number);
        const sufijo = h >= 12 ? 'PM' : 'AM';
        const h12 = h % 12 === 0 ? 12 : h % 12;
        return `${h12}:${String(m).padStart(2, '0')} ${sufijo}`;
    }

    // S-2-2026 para internos; S-2-2026 · Externos 1 para externos
    function textoPeriodo(g) {
        return g.subperiodo_numero ? `${g.periodo} · Externos ${g.subperiodo_numero}` : g.periodo;
    }

    function celda(contenido) {
        const td = document.createElement('td');
        if (contenido instanceof Node) {
            td.appendChild(contenido);
        } else {
            td.textContent = contenido;
        }
        return td;
    }

    function botonIcono(icono, titulo, alHacerClic, apagado) {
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

    // ---------- Mis grupos ----------

    function pintarGrupos() {
        const cuerpo = document.getElementById('tablaGrupos');
        cuerpo.innerHTML = '';

        if (!grupos.length) {
            const fila = document.createElement('tr');
            const vacia = celda('Todavía no tienes grupos asignados.');
            vacia.colSpan = 7;
            fila.appendChild(vacia);
            cuerpo.appendChild(fila);
        }

        grupos.forEach(g => {
            const fila = document.createElement('tr');
            if (!g.activo) {
                fila.style.opacity = '0.5';
            }

            fila.append(
                celda(`${g.clave} · ${g.nivel}${g.activo ? '' : ' (Inactivo)'}`),
                celda(textoPeriodo(g) + (g.concluido ? ' · Concluido' : '')),
                celda(`${a12(g.hora_inicio)} - ${a12(g.hora_fin)}`),
                celda(g.salon),
                celda(`${g.aceptados} / ${g.cupo}`),
                celda(`${g.con_resultado} de ${g.aceptados}`),
                celdaAcciones([botonIcono('bi-people', 'Ver alumnos', () => abrirAlumnos(g))])
            );

            cuerpo.appendChild(fila);
        });

        document.getElementById('contadorGrupos').textContent = `${grupos.length} grupos`;
    }

    async function cargarGrupos() {
        try {
            const respuesta = await fetch('/docente/grupos', { headers: cabeceras });
            if (!respuesta.ok) {
                await mostrarError(respuesta, 'No se pudieron cargar los grupos.', 'pagina');
                return;
            }
            grupos = await respuesta.json();
            pintarGrupos();
        } catch {
            mostrarAlertaPagina('Error de conexión al cargar los grupos.', 'error');
        }
    }

    // ---------- Alumnos y resultado ----------

    // Trae los alumnos aceptados del grupo abierto y dibuja la tabla
    async function cargarAlumnos() {
        const respuesta = await fetch(`/docente/grupos/${grupoAbierto.id}/alumnos`, { headers: cabeceras });

        if (!respuesta.ok) {
            await mostrarError(respuesta, 'No se pudieron cargar los alumnos.', 'modal');
            return false;
        }

        pintarAlumnos(await respuesta.json());
        return true;
    }

    // Colores del botón elegido
    const resaltados = {
        acreditado: { fondo: '#e3f1e3', color: '#2e6b3a' },
        no_acreditado: { fondo: '#fbe3e0', color: '#b5432f' }
    };

    function pintarAlumnos(alumnos) {
        const cuerpo = document.getElementById('tablaAlumnos');
        const bloqueado = grupoAbierto.concluido;
        cuerpo.innerHTML = '';

        document.getElementById('cajaAlumnos').hidden = !alumnos.length;
        document.getElementById('sinAlumnos').hidden = alumnos.length > 0;

        alumnos.forEach(a => {
            const fila = document.createElement('tr');

            // Un clic marca; pulsar el elegido otra vez lo quita; pulsar el otro lo cambia
            const botones = ['acreditado', 'no_acreditado'].map(r => {
                const elegido = a.resultado === r;

                const boton = botonIcono(
                    r === 'acreditado' ? 'bi-check2' : 'bi-x-lg',
                    elegido ? `${estadosResultado[r]} (pulsa para quitarlo)` : estadosResultado[r],
                    () => marcar(a, elegido ? 'pendiente' : r),
                    bloqueado
                );

                if (elegido) {
                    boton.style.background = resaltados[r].fondo;
                    boton.style.color = resaltados[r].color;
                }

                return boton;
            });

            fila.append(
                celda(a.nombre),
                celda(a.numero_control || a.correo),
                celda(estadosResultado[a.resultado]),
                celdaAcciones(botones)
            );

            cuerpo.appendChild(fila);
        });
    }

    // Abre la ventana con los datos del grupo y sus alumnos
    async function abrirAlumnos(g) {
        grupoAbierto = g;

        const datos = ventana.querySelectorAll('.resumen b');
        datos[0].textContent = `${g.clave} · ${g.nivel}`;
        datos[1].textContent = `${a12(g.hora_inicio)} - ${a12(g.hora_fin)}`;
        datos[2].textContent = g.salon;
        datos[3].textContent = textoPeriodo(g);

        document.getElementById('avisoConcluido').hidden = !g.concluido;

        if (await cargarAlumnos()) {
            ventana.showModal();
        }
    }

    // Guarda el resultado de un alumno al instante
    let guardando = false;

    async function marcar(alumno, resultado) {
        if (guardando) return;

        if (resultado === 'pendiente') {
            const confirmacion = await Swal.fire({
                title: '¿Quitar resultado?',
                text: `Se volverá a marcar como pendiente el resultado de ${alumno.nombre}.`,
                icon: 'warning',
                target: ventana,
                showCancelButton: true,
                confirmButtonText: 'Sí, quitar',
                cancelButtonText: 'Cancelar'
            });
            if (!confirmacion.isConfirmed) return;
        }

        guardando = true;

        try {
            const respuesta = await fetch(`/docente/inscripciones/${alumno.id}/resultado`, {
                method: 'PUT',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ resultado })
            });

            if (!respuesta.ok) {
                await mostrarError(respuesta, 'No se pudo guardar el resultado.', 'modal');
                return;
            }

            const data = await respuesta.json().catch(() => ({}));
            mostrarAlertaModal(data.message || 'Resultado actualizado correctamente.', 'exito');
            await cargarAlumnos();
            cargarGrupos();
        } catch {
            mostrarAlertaModal('Error de conexión al guardar el resultado.', 'error');
        } finally {
            guardando = false;
        }
    }

    // ---------- Cerrar ventanas ----------
    document.addEventListener('click', e => {
        const cerrar = e.target.closest('[data-cerrar]');
        if (cerrar) cerrar.closest('dialog').close();
    });

    cargarGrupos();
</script>
<script src="/front/login/sesion.js"></script>
</body>
</html>