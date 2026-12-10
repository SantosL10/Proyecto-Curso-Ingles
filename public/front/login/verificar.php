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
    <link rel="stylesheet" href="css/estilos.css">
    <link rel="icon" href="../img/logo_its.png">
</head>
<body>
<div class="login">

    <section class="login-arte" aria-hidden="true">
        <span class="burbuja b1"></span><span class="burbuja b2"></span><span class="burbuja b3"></span>
        <span class="burbuja b4"></span><span class="burbuja b5"></span>
        <div class="frase">
            <h2>Crea tu cuenta<br>en tres pasos.</h2>
            <p>Te enviaremos un código a tu correo para que crees tu contraseña.</p>
        </div>
    </section>

    <section class="login-lado">
        <div class="login-tarjeta">
            <ol class="pasos" aria-label="Paso 2 de 3"><li class="hecho"><i class="bi bi-check-lg"></i></li><li class="activo">2</li><li>3</li></ol>

            <div class="registro-titulo">
                <h1>Revisa tu correo</h1>
                <p id="textoCorreo">Enviamos un código de 6 dígitos a tu correo. Expira en 10 minutos.</p>
            </div>

            <div id="mensajeVerificar" hidden style="margin-bottom: 14px; padding: 10px 14px; border-radius: 8px; font-size: 14px;"></div>

            <form id="formVerificar" novalidate>
                <div class="campo">
                    <label for="codigo">Código de verificación</label>
                    <input class="input input-codigo" type="text" id="codigo" name="codigo" maxlength="6" placeholder="••••••" inputmode="numeric" required>
                </div>
                <button type="submit" id="btnVerificar" class="btn btn-verde btn-ancho">Verificar código</button>
                <p class="reenviar"><a href="#" id="reenviarCodigo" class="enlace"><i class="bi bi-arrow-repeat"></i> Reenviar código</a></p>
            </form>

            <div class="login-registro">
                <a href="../index.php" class="enlace"><i class="bi bi-arrow-left"></i> Regresar al login</a>
            </div>
        </div>
    </section>
</div>
<script>
    const form = document.getElementById('formVerificar');
    const btn = document.getElementById('btnVerificar');
    const reenviar = document.getElementById('reenviarCodigo');
    const msg = document.getElementById('mensajeVerificar');
    const textoCorreo = document.getElementById('textoCorreo');

    const correoGuardado = sessionStorage.getItem('registro_correo');
    const nombreGuardado = sessionStorage.getItem('registro_nombre');

    if (correoGuardado) {
        textoCorreo.innerHTML = `Enviamos un código de 6 dígitos a <b>${correoGuardado.replace(/</g, '&lt;')}</b>. Expira en 10 minutos.`;
    }

    function mostrarMensaje(texto, esError = true) {
        msg.textContent = texto;
        msg.hidden = false;
        msg.style.background = esError ? 'rgba(220, 53, 69, 0.12)' : 'rgba(25, 135, 84, 0.14)';
        msg.style.color = esError ? '#842029' : '#0f5132';
        msg.style.border = esError ? '1px solid rgba(220, 53, 69, 0.35)' : '1px solid rgba(25, 135, 84, 0.35)';
    }

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        btn.disabled = true;
        msg.hidden = true;

        const codigo = document.getElementById('codigo').value.trim();

        try {
            const resp = await fetch('/registro/verificar-codigo', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ codigo })
            });

            const data = await resp.json();

            if (!resp.ok) {
                const primerError = data.errors ? Object.values(data.errors)[0][0] : null;
                mostrarMensaje(primerError || data.mensaje || 'Código inválido.', true);
                btn.disabled = false;
                return;
            }

            window.location.href = 'crear_password.php';
        } catch (err) {
            mostrarMensaje('Error de conexión al verificar el código.', true);
            btn.disabled = false;
        }
    });

    reenviar.addEventListener('click', async (e) => {
        e.preventDefault();
        if (!correoGuardado || !nombreGuardado) {
            window.location.href = 'registro.php';
            return;
        }

        msg.hidden = true;

        try {
            const resp = await fetch('/registro/enviar-codigo', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ name: nombreGuardado, email: correoGuardado })
            });

            const data = await resp.json();
            if (!resp.ok) {
                mostrarMensaje(data.mensaje || 'No se pudo reenviar el código.', true);
                return;
            }

            mostrarMensaje('Te enviamos un código nuevo a tu correo.', false);
        } catch (err) {
            mostrarMensaje('Error de conexión al reenviar el código.', true);
        }
    });
</script>
</body>
</html>
