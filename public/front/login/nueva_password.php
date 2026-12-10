<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nueva contraseña</title>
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
            <h2>NUEVA<br>CONTRASEÑA</h2>
        </div>
    </section>

    <section class="login-lado">
        <div class="login-tarjeta">
            <div class="login-cabecera">
                <img src="/front/img/logo_its.png" alt="Logo ITSCC">
                <div>
                    <h1>CLE APP</h1>
                    <small>Crea tu nueva contraseña</small>
                </div>
            </div>

            <div id="alertaPass" class="alerta-banner" role="alert">
                <i id="alertaIcono" class="bi bi-exclamation-triangle-fill"></i>
                <span id="alertaTexto"></span>
            </div>

            <form id="formNuevaPass" novalidate>
                <div class="campo">
                    <label for="password">Nueva contraseña</label>
                    <div class="input-icono">
                        <input class="input" type="password" id="password" placeholder="Mínimo 6 caracteres">
                        <button type="button" class="icono toggle-pass" data-target="password" aria-label="Mostrar u ocultar contraseña" style="background:none;border:0;cursor:pointer;padding:0;">
                            <i class="bi bi-lock-fill"></i>
                        </button>
                    </div>
                </div>

                <div class="campo">
                    <label for="password_confirmation">Confirmar contraseña</label>
                    <div class="input-icono">
                        <input class="input" type="password" id="password_confirmation" placeholder="Repite tu contraseña">
                        <button type="button" class="icono toggle-pass" data-target="password_confirmation" aria-label="Mostrar u ocultar confirmación de contraseña" style="background:none;border:0;cursor:pointer;padding:0;">
                            <i class="bi bi-lock-fill"></i>
                        </button>
                    </div>
                </div>

                <div class="login-pie">
                    <a href="/front/index.php" class="enlace">Cancelar</a>
                    <button type="submit" id="btnGuardar" class="btn btn-verde">Guardar <i class="bi bi-check-lg"></i></button>
                </div>
            </form>
        </div>
    </section>
</div>

<script>
    const email = sessionStorage.getItem('cle_rec_email');
    const codigo = sessionStorage.getItem('cle_rec_codigo');
    if (!email || !codigo) window.location.href = '/front/login/recuperar.php';

    document.querySelectorAll('.toggle-pass').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.dataset.target);
            const icon = btn.querySelector('i');
            if (!input) return;

            const mostrar = input.type === 'password';
            input.type = mostrar ? 'text' : 'password';
            if (icon) {
                icon.className = mostrar ? 'bi bi-unlock-fill' : 'bi bi-lock-fill';
            }
        });
    });

    const alertaEl = document.getElementById('alertaPass');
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

    document.getElementById('formNuevaPass').addEventListener('submit', async (e) => {
        e.preventDefault();
        const password = document.getElementById('password').value;
        const password_confirmation = document.getElementById('password_confirmation').value;
        const btn = document.getElementById('btnGuardar');

        if (password.length < 6) {
            mostrarBanner('La contraseña debe tener al menos 6 caracteres.');
            return;
        }
        if (password !== password_confirmation) {
            mostrarBanner('Las contraseñas no coinciden.');
            return;
        }

        btn.disabled = true;
        try {
            const res = await fetch('/recuperar/guardar-password', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ email, codigo, password, password_confirmation })
            });
            const datos = await res.json();

            if (res.ok) {
                sessionStorage.removeItem('cle_rec_email');
                sessionStorage.removeItem('cle_rec_codigo');
                mostrarBanner('Contraseña actualizada. Redirigiendo al login...', 'exito');
                setTimeout(() => window.location.href = '/front/index.php', 1500);
            } else {
                const msg = datos.errors ? Object.values(datos.errors)[0][0] : (datos.mensaje || 'No se pudo actualizar.');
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
