<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificar código</title>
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
            <h2>VERIFICA<br>TU CÓDIGO</h2>
        </div>
    </section>

    <section class="login-lado">
        <div class="login-tarjeta">
            <div class="login-cabecera">
                <img src="/front/img/logo_its.png" alt="Logo ITSCC">
                <div>
                    <h1>CLE APP</h1>
                    <small>Enviamos un código de 6 dígitos a tu correo</small>
                </div>
            </div>

            <div id="alertaVer" class="alerta-banner" role="alert">
                <i id="alertaIcono" class="bi bi-exclamation-triangle-fill"></i>
                <span id="alertaTexto"></span>
            </div>

            <form id="formVerificar" novalidate>
                <div class="campo">
                    <label for="codigo">Código de verificación</label>
                    <!--
                    <div class="input-icono">
                        <input class="input" type="text" id="codigo" maxlength="6" inputmode="numeric" placeholder="000000">
                        <span class="icono"><i class="bi bi-shield-lock-fill"></i></span>
                    </div>-->
                    <input class="input input-codigo" type="text" id="codigo" maxlength="6" inputmode="numeric" placeholder="••••••">
                </div>

                <div class="login-pie">
                    <a href="/front/login/recuperar.php" class="enlace">Cambiar correo</a>
                    <button type="submit" id="btnVerificar" class="btn btn-verde">Verificar <i class="bi bi-arrow-right"></i></button>
                </div>
            </form>
        </div>
    </section>
</div>

<script>
    const email = sessionStorage.getItem('cle_rec_email');
    if (!email) window.location.href = '/front/login/recuperar.php';

    const alertaEl = document.getElementById('alertaVer');
    const alertaTexto = document.getElementById('alertaTexto');

    function mostrarBanner(mensaje) {
        alertaTexto.textContent = mensaje;
        alertaEl.classList.remove('visible');
        void alertaEl.offsetWidth;
        alertaEl.classList.add('visible');
    }

    document.getElementById('formVerificar').addEventListener('submit', async (e) => {
        e.preventDefault();
        const codigo = document.getElementById('codigo').value.trim();
        const btn = document.getElementById('btnVerificar');

        if (!/^\d{6}$/.test(codigo)) {
            mostrarBanner('Ingresa el código de 6 dígitos.');
            return;
        }

        btn.disabled = true;
        try {
            const res = await fetch('/recuperar/verificar-codigo', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ email, codigo })
            });
            const datos = await res.json();

            if (res.ok) {
                sessionStorage.setItem('cle_rec_codigo', codigo);
                window.location.href = '/front/login/nueva_password.php';
            } else {
                mostrarBanner(datos.mensaje || 'Código incorrecto.');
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
