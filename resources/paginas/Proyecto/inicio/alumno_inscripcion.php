<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscripción</title>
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
        <a href="alumno_inscripcion.php" class="activo"><i class="bi bi-journal-text"></i>Inscripciones</a>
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

        <section class="tarjeta">
            <div class="tarjeta-titulo">
                <h2>Formulario de inscripciones</h2>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <span class="estado activo" id="periodoInfo" hidden></span>
                    <span class="estado activo" id="estadoForm">Activo</span>
                </div>
            </div>

            <p id="aviso" hidden style="margin: 0 0 16px; padding: 12px 16px; border-radius: 8px; background: rgba(0,0,0,0.05);"></p>

            <form enctype="multipart/form-data" novalidate>
                <div class="form-rejilla">
                    <div class="campo completo">
                        <label for="tipoRegistro">Tipo de registro</label>
                        <input class="input" type="text" id="tipoRegistro" readonly>
                    </div>

                    <div class="campo solo-interno">
                        <label for="numeroControl">No. Control</label>
                        <input class="input" type="text" id="numeroControl" name="numero_control" readonly placeholder="">
                    </div>

                    <div class="campo">
                        <label for="nivel">Nivel</label>
                        <input class="input" type="text" id="nivel" readonly placeholder="nivel">
                        <input type="hidden" id="nivelId" name="nivel_id">
                    </div>

                    <div class="campo solo-interno">
                        <label for="semestre">Semestre</label>
                        <select class="select" id="semestre" name="semestre"></select>
                    </div>

                    <div class="campo">
                        <label for="nombre">Nombre</label>
                        <input class="input" type="text" id="nombre" name="nombre" readonly placeholder="Nombre">
                    </div>
                    <div class="campo">
                        <label for="celular">Celular</label>
                        <input class="input" type="tel" id="celular" name="celular" placeholder="613 000 0000">
                    </div>
                    <div class="campo">
                        <label for="correo">Correo</label>
                        <input class="input" type="email" id="correo" name="correo" readonly>
                    </div>
                    <div class="campo">
                        <label for="horario">Horario</label>
                        <select class="select" id="horario" name="grupo_id"></select>
                    </div>

                    <div class="campo solo-interno">
                        <label for="carrera">Carrera</label>
                        <select class="select" id="carrera" name="carrera_id"></select>
                    </div>

                    <div class="campo solo-externo" hidden>
                        <label for="referenciaPago">Referencia de pago</label>
                        <input class="input" type="text" id="referenciaPago" name="referencia_pago" placeholder="Número de referencia del pago">
                    </div>

                    <div class="campo solo-externo" hidden>
                        <label>Comprobante de pago</label>
                        <label class="subir-archivo" for="comprobante">
                            <i class="bi bi-cloud-arrow-up"></i>
                            <span id="nombreArchivo">Subir imagen</span>
                            <small>JPG o PNG</small>
                        </label>
                        <input type="file" id="comprobante" name="comprobante" accept="image/png, image/jpeg" hidden>
                    </div>
                </div>

                <div class="form-botones">
                    <button type="reset" class="btn btn-rosa"><i class="bi bi-x-lg"></i> Cancelar</button>
                    <button type="submit" class="btn btn-verde" id="guardar"><i class="bi bi-check2"></i> Guardar</button>
                </div>
            </form>
        </section>
    </main>
</div>

<script>
    const cabeceras = { 'Accept': 'application/json' };
    const tipo = document.getElementById('tipoRegistro');
    const form = document.querySelector('form');
    const aviso = document.getElementById('aviso');
    const guardar = document.getElementById('guardar');
    const estadoForm = document.getElementById('estadoForm');
    const nivelInput = document.getElementById('nivel');
    const nivelIdInput = document.getElementById('nivelId');
    const celularInput = document.getElementById('celular');
    const timersBanner = new WeakMap();
    let datos = {};
    let tipoInicial = 'interno';

    // ---------- Banner ----------

    function mostrarAlertaPagina(mensaje, tipoAlerta = 'error') {
        const el = document.getElementById('alertaPagina');
        const iconoEl = document.getElementById('alertaPaginaIcono');
        const textoEl = document.getElementById('alertaPaginaTexto');

        if (timersBanner.has(el)) {
            clearTimeout(timersBanner.get(el));
        }

        textoEl.textContent = mensaje;
        el.classList.remove('alerta-exito', 'visible');

        if (tipoAlerta === 'exito') {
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

    function extraerMensajeError(errorData, fallback = 'No se pudo guardar la inscripción.') {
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

    // Llena un select con opciones [{ valor, texto }] (sin usar innerHTML)
    function llenarSelect(select, textoInicial, items) {
        select.innerHTML = '';
        const inicial = document.createElement('option');
        inicial.value = '';
        inicial.textContent = textoInicial;
        select.appendChild(inicial);

        items.forEach(item => {
            const opcion = document.createElement('option');
            opcion.value = item.valor;
            opcion.textContent = item.texto;
            select.appendChild(opcion);
        });
    }

    // Muestra los campos de interno o de externo según lo que se elija
    function mostrarCampos() {
        const esInterno = tipoInicial === 'interno';
        document.querySelectorAll('.solo-interno').forEach(c => c.hidden = !esInterno);
        document.querySelectorAll('.solo-externo').forEach(c => c.hidden = esInterno);
    }

    // Periodo y meses del curso junto a "Activo"
    function mostrarPeriodo() {
        const d = datos[tipoInicial];
        const interno = tipoInicial === 'interno';
        const curso = interno ? d.periodo : d.subperiodo;
        const el = document.getElementById('periodoInfo');

        el.hidden = !curso;
        if (!curso) return;

        const mes = f => new Date(f.slice(0, 10) + 'T00:00:00').toLocaleDateString('es-MX', { month: 'long' });
        const nombre = interno ? d.periodo.nombre : `${d.periodo.nombre} · Externos ${d.subperiodo.numero}`;

        el.textContent = `Periodo ${nombre}: ${mes(curso.fecha_inicio)} - ${mes(curso.fecha_fin)}`;
    }

    // Muestra el tipo que le corresponde por su correo y a qué periodo (o subperiodo) se inscribe
    function mostrarTipo() {
        const d = datos[tipoInicial];
        mostrarPeriodo();

        if (tipoInicial === 'interno') {
            tipo.value = 'Estudiante interno';
        } else {
            tipo.value = 'Estudiante externo' + (d.subperiodo ? ` · ${d.periodo.nombre} · Externos ${d.subperiodo.numero}` : '');
        }
    }

    // Muestra un aviso y bloquea el formulario
    function bloquear(mensaje) {
        aviso.textContent = mensaje;
        aviso.hidden = false;
        guardar.disabled = true;

        form.querySelectorAll('input, select').forEach(campo => {
            campo.disabled = true;
        });
    }

    // Deja solo el celular editable cuando el alumno ya está inscrito
    function aplicarModoSoloCelular(soloCelular) {
        const semestre = document.getElementById('semestre');
        const horario = document.getElementById('horario');
        const carrera = document.getElementById('carrera');
        const referenciaPago = document.getElementById('referenciaPago');
        const comprobante = document.getElementById('comprobante');
        const subirArchivoLabel = document.querySelector('label.subir-archivo');

        referenciaPago.readOnly = soloCelular;

        semestre.disabled = soloCelular;
        horario.disabled = soloCelular;
        carrera.disabled = soloCelular;
        comprobante.disabled = soloCelular;

        if (subirArchivoLabel) {
            subirArchivoLabel.style.pointerEvents = soloCelular ? 'none' : '';
            subirArchivoLabel.style.opacity = soloCelular ? '0.6' : '';
        }

        celularInput.readOnly = false;
        celularInput.disabled = false;
    }

    // Pinta el formulario con los datos del tipo elegido
    function pintar() {
        const d = datos[tipoInicial];
        aviso.hidden = true;
        guardar.disabled = false;
        form.querySelectorAll('input, select').forEach(campo => {
            campo.disabled = false;
        });
        aplicarModoSoloCelular(false);

        nivelInput.value = '';
        nivelIdInput.value = '';
        llenarSelect(document.getElementById('horario'), 'Selecciona el horario', []);
        llenarSelect(document.getElementById('semestre'), 'Selecciona el semestre',
            Array.from({ length: 12 }, (_, i) => ({ valor: i + 1, texto: `${i + 1}°` })));
        llenarSelect(document.getElementById('carrera'), 'Selecciona la carrera',
            d.carreras.map(c => ({ valor: c.id, texto: c.nombre })));

        // Datos que ya se conocen de la cuenta o del alumno
        document.getElementById('correo').value = d.correo;
        document.getElementById('nombre').value = d.nombre || '';
        celularInput.value = d.alumno ? (d.alumno.celular || '') : '';

        // El número de control sale del correo institucional y no se puede modificar
        document.getElementById('numeroControl').value =
            (d.alumno && d.alumno.numero_control) || d.control_sugerido || '';

        if (d.alumno) {
            if (d.alumno.semestre) document.getElementById('semestre').value = d.alumno.semestre;
            if (d.alumno.carrera_id) document.getElementById('carrera').value = d.alumno.carrera_id;
        }

        const disponible = d.permitido && d.abierto;
        estadoForm.textContent = disponible ? 'Activo' : 'Inactivo';
        estadoForm.className = 'estado ' + (disponible ? 'activo' : 'inactivo');

        if (!d.permitido) {
            bloquear(d.motivo);
            return;
        }

        if (!d.abierto) {
            const quienes = tipoInicial === 'interno' ? 'internos' : 'externos';
            bloquear(`Las inscripciones de estudiantes ${quienes} no están abiertas por el momento.`);
            return;
        }

        if (d.inscripcion) {
            const i = d.inscripcion;
            const estado = i.estado === 'pendiente' ? 'pendiente de validar' : 'aceptada';
            nivelInput.value = `${i.clave} · ${i.nivel}`;
            nivelIdInput.value = i.nivel_id || '';
            llenarSelect(document.getElementById('horario'), `${a12(i.hora_inicio)} - ${a12(i.hora_fin)} (Salón ${i.salon})`, []);

            aplicarModoSoloCelular(true);
            aviso.textContent = `Ya estás inscrito en ${i.clave} · ${i.nivel}, salón ${i.salon}, de ${a12(i.hora_inicio)} a ${a12(i.hora_fin)} (${estado}). Solo puedes actualizar tu número de celular.`;
            aviso.hidden = false;
            guardar.disabled = false;
            return;
        }

        // Sin calificación todavía: solo puede cambiar el celular
        if (d.bloqueo) {
            bloquear(d.bloqueo);
            celularInput.disabled = false;
            guardar.disabled = false;
            return;
        }

        if (!d.nivel) {
            bloquear('No hay más niveles disponibles para ti en este tipo de registro.');
            return;
        }

        nivelInput.value = `${d.nivel.clave} · ${d.nivel.nombre}`;
        nivelIdInput.value = d.nivel.id;

        if (!d.horarios.length) {
            bloquear('Por ahora no hay horarios con lugar disponible para tu nivel.');
            return;
        }

        llenarSelect(document.getElementById('horario'), 'Selecciona el horario',
            d.horarios.map(h => ({
                valor: h.grupo_id,
                texto: `${a12(h.hora_inicio)} - ${a12(h.hora_fin)} · Salón ${h.salon} (${h.disponibles} lugares)`
            })));

        // Después de la primera inscripción, semestre y carrera quedan fijos
        document.getElementById('semestre').disabled = d.datos_fijos;
        document.getElementById('carrera').disabled = d.datos_fijos;
    }

    // Carga los datos de los dos tipos
    async function cargar() {
        try {
            const respuestas = await Promise.all(['interno', 'externo'].map(t =>
                fetch(`/alumno/formulario?tipo=${t}`, { headers: cabeceras }).then(r => r.json())));

            datos = { interno: respuestas[0], externo: respuestas[1] };

            // El correo decide su tipo: institucional es interno y personal es externo
            tipoInicial = datos.interno.correo_institucional ? 'interno' : 'externo';

            // Si la inscripción de su tipo no está abierta, va a la página de inscripción inactiva
            if (!datos[tipoInicial].abierto) {
                window.location.href = '/front/Proyecto/inicio/alumno_inscripcion_inactiva.php';
                return;
            }

            mostrarTipo();
            mostrarCampos();
            pintar();
        } catch (error) {
            mostrarAlertaPagina('No se pudo cargar el formulario de inscripción.', 'error');
        }
    }

    // Al presionar "Cancelar" el formulario vuelve a su estado inicial
    form.addEventListener('reset', () => setTimeout(() => {
        mostrarTipo();
        mostrarCampos();
        pintar();
        document.getElementById('nombreArchivo').textContent = 'Subir imagen';
    }));

    // Muestra el nombre de la imagen que se eligió
    document.getElementById('comprobante').addEventListener('change', e => {
        const archivo = e.target.files[0];
        document.getElementById('nombreArchivo').textContent = archivo ? archivo.name : 'Subir imagen';
    });

    // Guarda la inscripción (o solo el celular si no puede cambiar nada más)
    form.addEventListener('submit', async e => {
        e.preventDefault();
        guardar.disabled = true;

        try {
            const d = datos[tipoInicial];
            const cuerpo = d && (d.inscripcion || d.bloqueo)
                ? (() => {
                    const fd = new FormData();
                    fd.append('celular', celularInput.value);
                    return fd;
                })()
                : new FormData(form);

            const respuesta = await fetch('/alumno/inscripcion', {
                method: 'POST',
                headers: cabeceras,
                body: cuerpo
            });
            const resultado = await respuesta.json();

            if (!respuesta.ok) {
                mostrarAlertaPagina(extraerMensajeError(resultado, 'No se pudo guardar la inscripción.'), 'error');
                guardar.disabled = false;
                return;
            }

            mostrarAlertaPagina(resultado.message || 'Inscripción registrada correctamente.', 'exito');
            await cargar();
        } catch (error) {
            mostrarAlertaPagina('Error de conexión. Intenta de nuevo.', 'error');
            guardar.disabled = false;
        }
    });

    cargar();
</script>
<script src="/front/login/sesion.js"></script>
</body>
</html>