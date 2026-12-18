<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar contraseña</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="/front/login/css/estilos.css">
    <link rel="icon" href="/front/img/logo_its.png">
</head>
<body>
<div class="login">
    <section class="login-arte" aria-hidden="true">
        <span class="burbuja b1"></span><span class="burbuja b2"></span><span class="burbuja b3"></span>
        <span class="burbuja b4"></span><span class="burbuja b5"></span>
        <div class="frase">
            <h2>ESTABLECER<br>ACCESO</h2>
        </div>
    </section>

    <section class="login-lado">
        <div class="login-tarjeta">
            <div class="login-cabecera">
                <img src="/front/img/logo_its.png" alt="Logo ITSCC">
                <div>
                    <h1>CLE APP</h1>
                    <small>Restablecer contraseña</small>
                </div>
            </div>

            <div id="alertaRec" class="alerta-banner" role="alert">
                <i id="alertaIcono" class="bi bi-exclamation-triangle-fill"></i>
                <span id="alertaTexto"></span>
            </div>

            <form id="formRecuperar" novalidate>
                <div class="campo">
                    <label for="email">Correo registrado</label>
                    <div class="input-icono">
                        <input class="input" type="email" id="email" name="email" placeholder="correo@cdconstitucion.tecnm.mx">
                        <span class="icono"><i class="bi bi-envelope-fill"></i></span>
                    </div>
                </div>

                <div class="login-pie">
                    <a href="/front/index.php" class="enlace">Volver al login</a>
                    <button type="submit" id="btnEnviar" class="btn btn-verde">Enviar código <i class="bi bi-arrow-right"></i></button>
                </div>
            </form>
        </div>
    </section>
</div>

<script>
    const alertaEl = document.getElementById('alertaRec');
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
        void alertaEl.offsetWidth;
        alertaEl.classList.add('visible');
    }

    document.getElementById('formRecuperar').addEventListener('submit', async (e) => {
        e.preventDefault();
        const email = document.getElementById('email').value.trim();
        const btn = document.getElementById('btnEnviar');

        if (!email) {
            mostrarBanner('Por favor, especifique su correo electrónico.');
            return;
        }

        btn.disabled = true;
        try {
            const res = await fetch('/recuperar/enviar-codigo', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ email })
            });
            const datos = await res.json();

            if (res.ok) {
                sessionStorage.setItem('cle_rec_email', datos.email || email);
                window.location.href = '/front/login/verificar_recuperacion.php';
            } else {
                const msg = datos.errors ? Object.values(datos.errors)[0][0] : (datos.mensaje || 'Error al enviar código.');
                mostrarBanner(msg);
            }
        } catch {
            mostrarBanner('No se pudo conectar con el servidor.');
        } finally {
            btn.disabled = false;
        }
    });
</script>
</body>
</html>
