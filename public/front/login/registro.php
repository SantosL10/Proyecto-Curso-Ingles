<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro</title>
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
            <ol class="pasos" aria-label="Paso 1 de 3"><li class="activo">1</li><li>2</li><li>3</li></ol>

            <div class="registro-titulo">
                <h1>Registro</h1>
                <p>Escribe tus datos y te enviaremos un código de verificación.</p>
            </div>

            <div id="mensajeRegistro" hidden style="margin-bottom: 14px; padding: 10px 14px; border-radius: 8px; font-size: 14px;"></div>

            <form id="formRegistro" novalidate>
                <div class="campo">
                    <label for="nombre">Nombre completo</label>
                    <div class="input-icono">
                        <input class="input" type="text" id="nombre" name="name" placeholder="Nombre y apellidos" required>
                        <span class="icono"><i class="bi bi-person-fill"></i></span>
                    </div>
                </div>
                <div class="campo">
                    <label for="correo">Correo</label>
                    <div class="input-icono">
                        <input class="input" type="email" id="correo" name="email" placeholder="correo@cdconstitucion.tecnm.mx" required>
                        <span class="icono"><i class="bi bi-envelope-fill"></i></span>
                    </div>
                </div>
                <button type="submit" id="btnEnviar" class="btn btn-verde btn-ancho"><i class="bi bi-send-fill"></i> Enviar código</button>
            </form>

            <div class="login-registro">
                <a href="../index.php" class="enlace"><i class="bi bi-arrow-left"></i> Regresar al login</a>
            </div>
        </div>
    </section>
</div>
<script>
    const form = document.getElementById('formRegistro');
    const btn = document.getElementById('btnEnviar');
    const msg = document.getElementById('mensajeRegistro');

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

        const name = document.getElementById('nombre').value.trim();
        const email = document.getElementById('correo').value.trim();

        try {
            const resp = await fetch('/registro/enviar-codigo', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ name, email })
            });

            const data = await resp.json();

            if (!resp.ok) {
                const primerError = data.errors ? Object.values(data.errors)[0][0] : null;
                mostrarMensaje(primerError || data.mensaje || 'No se pudo enviar el código.', true);
                btn.disabled = false;
                return;
            }

            sessionStorage.setItem('registro_correo', data.email || email);
            sessionStorage.setItem('registro_nombre', name);
            window.location.href = 'verificar.php';
        } catch (err) {
            mostrarMensaje('Error de conexión al enviar el código.', true);
            btn.disabled = false;
        }
    });
</script>
</body>
</html>
