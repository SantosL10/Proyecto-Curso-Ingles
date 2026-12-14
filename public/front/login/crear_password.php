<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear contraseña</title>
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
            <ol class="pasos" aria-label="Paso 3 de 3"><li class="hecho"><i class="bi bi-check-lg"></i></li><li class="hecho"><i class="bi bi-check-lg"></i></li><li class="activo">3</li></ol>

            <div class="registro-titulo">
                <h1>Crea tu contraseña</h1>
                <p>Tu correo quedó verificado. Elige una contraseña segura.</p>
            </div>

            <div id="mensajePassword" hidden style="margin-bottom: 14px; padding: 10px 14px; border-radius: 8px; font-size: 14px;"></div>

            <form id="formPassword" novalidate>
                <div class="campo">
                    <label for="pass1">Nueva contraseña</label>
                    <div class="input-icono">
                        <input class="input" type="password" id="pass1" name="password" placeholder="Mínimo 8 caracteres" required>
                        <button type="button" class="icono ver" data-campo="pass1"><i class="bi bi-lock-fill"></i></button>
                    </div>
                </div>
                <div class="campo">
                    <label for="pass2">Confirmar contraseña</label>
                    <div class="input-icono">
                        <input class="input" type="password" id="pass2" name="password_confirmation" placeholder="Repite tu contraseña" required>
                        <button type="button" class="icono ver" data-campo="pass2"><i class="bi bi-lock-fill"></i></button>
                    </div>
                </div>
                <button type="submit" id="btnGuardar" class="btn btn-verde btn-ancho"><i class="bi bi-check2"></i> Guardar contraseña</button>
            </form>

            <div class="login-registro">
                <a href="../index.php" class="enlace"><i class="bi bi-arrow-left"></i> Regresar al login</a>
            </div>
        </div>
    </section>
</div>
<script>
    document.querySelectorAll('.ver').forEach(b => b.addEventListener('click', () => {
        const c = document.getElementById(b.dataset.campo), oculto = c.type === 'password';
        c.type = oculto ? 'text' : 'password';
        b.innerHTML = oculto ? '<i class="bi bi-unlock-fill"></i>' : '<i class="bi bi-lock-fill"></i>';
    }));

    const form = document.getElementById('formPassword');
    const btn = document.getElementById('btnGuardar');
    const msg = document.getElementById('mensajePassword');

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

        const password = document.getElementById('pass1').value;
        const password_confirmation = document.getElementById('pass2').value;

        try {
            const resp = await fetch('/registro/guardar-password', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ password, password_confirmation })
            });

            const data = await resp.json();

            if (!resp.ok) {
                const primerError = data.errors ? Object.values(data.errors)[0][0] : null;
                mostrarMensaje(primerError || data.mensaje || 'No se pudo guardar la contraseña.', true);
                btn.disabled = false;
                return;
            }

            sessionStorage.removeItem('registro_correo');
            sessionStorage.removeItem('registro_nombre');
            mostrarMensaje(data.mensaje || 'Registro completado.', false);
            setTimeout(() => {
                window.location.href = '../index.php';
            }, 1200);
        } catch (err) {
            mostrarMensaje('Error de conexión al guardar la contraseña.', true);
            btn.disabled = false;
        }
    });
</script>
</body>
</html>
