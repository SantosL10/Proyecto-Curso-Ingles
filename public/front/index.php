<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/front/login/css/estilos.css">
    <link rel="icon" href="/front/img/logo_its.png">

    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<div class="login">

    <!-- Panel decorativo -->
    <section class="login-arte" aria-hidden="true">
        <span class="burbuja b1"></span><span class="burbuja b2"></span><span class="burbuja b3"></span>
        <span class="burbuja b4"></span><span class="burbuja b5"></span>
        <div class="frase">
            <h2>BIENVENIDO!<br>CLE APP</h2>
        </div>
    </section>

    <!-- Tarjeta del login -->
    <section class="login-lado">
        <div class="login-tarjeta">
            <div class="login-cabecera">
                <img src="/front/img/logo_its.png" alt="Logo ITSCC">
                <div>
                    <h1>CLE APP</h1>
                    <small>Instituto Tecnológico Superior de Ciudad Constitución</small>
                </div>
            </div>

            <!-- Banner de alerta estilo referencia -->
            <div id="alertaLogin" class="alerta-banner" role="alert">
                <i id="alertaIcono" class="bi bi-exclamation-triangle-fill"></i>
                <span id="alertaTexto"></span>
            </div>

            <form id="formLogin" action="/login" method="POST" novalidate>
                <div class="campo">
                    <label for="email">Correo</label>
                    <div class="input-icono">
                        <input class="input" type="email" id="email" name="email" placeholder="correo@cdconstitucion.tecnm.mx">
                        <span class="icono"><i class="bi bi-person-fill"></i></span>
                    </div>
                </div>

                <div class="campo">
                    <label for="password">Contraseña</label>
                    <div class="input-icono">
                        <input class="input" type="password" id="password" name="password" placeholder="Tu contraseña">
                        <button type="button" class="icono" id="verPass" title="Mostrar contraseña"><i class="bi bi-lock-fill"></i></button>
                    </div>
                </div>

                <div class="login-pie">
                    <a href="/front/login/recuperar.php" class="enlace">Establecer contraseña</a>
                    <button type="submit" class="btn btn-verde">Login <i class="bi bi-arrow-right"></i></button>
                </div>
            </form>
            <!--
            <div class="login-registro">
                <a href="/front/login/registro.php" class="enlace">Registrarse</a>
            </div>-->
        </div>
    </section>
</div>

<script>
    // Mostrar y ocultar contraseña con el candado
    const btnPass = document.getElementById('verPass');
    const campoPass = document.getElementById('password');
    btnPass.addEventListener('click', () => {
        const oculto = campoPass.type === 'password';
        campoPass.type = oculto ? 'text' : 'password';
        btnPass.innerHTML = oculto ? '<i class="bi bi-unlock-fill"></i>' : '<i class="bi bi-lock-fill"></i>';
    });

    const alertaEl = document.getElementById('alertaLogin');
    const alertaTexto = document.getElementById('alertaTexto');
    const alertaIcono = document.getElementById('alertaIcono');

    function mostrarBanner(mensaje, tipo = 'error') {
        alertaTexto.textContent = mensaje;
        alertaEl.classList.remove('alerta-exito', 'visible');

        if (tipo === 'exito') {
            alertaEl.classList.add('alerta-exito');
            alertaIcono.className = 'bi bi-check-circle-fill';
        } else {
            alertaIcono.className = 'bi bi-exclamation-triangle-fill';
        }

        // Reinicia animación si ya estaba visible
        void alertaEl.offsetWidth;
        alertaEl.classList.add('visible');
    }

    const form = document.getElementById('formLogin');

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const email = document.getElementById('email').value.trim();
        const password = campoPass.value;

        // Validación rápida en front con el mismo banner
        if (!email) {
            mostrarBanner('Por favor, especifique el correo electrónico.', 'error');
            return;
        }
        if (!password) {
            mostrarBanner('Por favor, especifique la contraseña.', 'error');
            return;
        }

        try {
            const respuesta = await fetch('/login', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ email, password })
            });

            const datos = await respuesta.json();

            if (respuesta.ok) {
                //mostrarBanner('Inicio de sesión exitoso. Redirigiendo...', 'exito');

                const inicios = {
                    admin: '/front/Proyecto/inicio/inicio.php',
                    consulta: '/front/Proyecto/inicio/inicio.php',
                    docente: '/front/Proyecto/inicio/docente/misGrupos.php',
                    alumno: '/front/Proyecto/inicio/alumno_inscripcion.php'
                };
                window.location.href = inicios[datos.rol] || '/front/Proyecto/inicio/inicio.php';
            } else {
                // Si Laravel devuelve errores de validación (422), toma el primero
                let mensajeError = datos.mensaje || 'Revisa tus datos.';
                if (datos.errors) {
                    const primerCampo = Object.keys(datos.errors)[0];
                    if (primerCampo && datos.errors[primerCampo][0]) {
                        mensajeError = datos.errors[primerCampo][0];
                    }
                }
                mostrarBanner(mensajeError, 'error');
            }
        } catch (error) {
            mostrarBanner('No se pudo conectar con el servidor.', 'error');
        }
    });
</script>
</body>
</html>