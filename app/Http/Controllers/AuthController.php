<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

// Controlador de autenticacion
class AuthController extends Controller
{
    // Inicia sesión con correo y contraseña.
    public function login(Request $request)
    {
        $datos = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required'    => 'Por favor, especifique el correo electrónico.',
            'email.email'       => 'Por favor, ingrese un correo electrónico válido.',
            'password.required' => 'Por favor, especifique la contraseña.',
        ]);

        $usuario = User::where('email', strtolower(trim($datos['email'])))->first();

        if ($usuario && $usuario->password && Hash::check($datos['password'], $usuario->password) && ! $usuario->activo) {
            return response()->json(
                ['mensaje' => 'Tu usuario está desactivado. Contacta al administrador.'],
                403
            );
        }

        $credenciales = [
            'email'    => strtolower(trim($datos['email'])),
            'password' => $datos['password'],
            'activo'   => true,
        ];

        if (! Auth::attempt($credenciales)) {
            return response()->json(
                ['mensaje' => 'Correo o contraseña incorrectos.'],
                401
            );
        }

        $request->session()->regenerate();

        return response()->json(
            $request->user()->only('id', 'name', 'email', 'rol')
        );
    }

    // Cierra la sesion.
    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['mensaje' => 'Sesión cerrada.']);
    }

    // Devuelve el usuario con sesión iniciada, o null si no hay sesión
    public function sesion(Request $request)
    {
        return response()->json(
            $request->user()?->only('id', 'name', 'email', 'rol')
        );
    }

    // Paso 1 de registro: valida correo/nombre, determina rol y envía código de 6 dígitos
    public function enviarCodigoRegistro(Request $request)
    {
        $datos = $request->validate([
            'name'  => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
        ], [
            'name.required'  => 'Por favor, especifique tu nombre completo.',
            'email.required' => 'Por favor, especifique tu correo electrónico.',
            'email.email'    => 'Por favor, ingrese un correo electrónico válido.',
        ]);

        $correo = strtolower(trim($datos['email']));
        $nombre = trim($datos['name']);

        [$valido, $rol, $errorCorreo] = $this->clasificarCorreoRegistro($correo);

        if (! $valido) {
            return response()->json(['mensaje' => $errorCorreo], 422);
        }

        $usuarioExistente = User::where('email', $correo)->first();

        // Si ya existe y ya tiene contraseña definida, ya está registrado
        if ($usuarioExistente && ! empty($usuarioExistente->password)) {
            return response()->json(
                ['mensaje' => 'Este correo ya cuenta con una contraseña registrada. Inicia sesión.'],
                422
            );
        }

        $codigo = (string) random_int(100000, 999999);
        $expiraAt = now()->addMinutes(10);

        DB::table('codigos_verificacion')
            ->where('email', $correo)
            ->where('tipo', 'registro')
            ->where('usado', false)
            ->update(['usado' => true]);

        DB::table('codigos_verificacion')->insert([
            'email'      => $correo,
            'codigo'     => Hash::make($codigo),
            'tipo'       => 'registro',
            'expira_at'  => $expiraAt,
            'intentos'   => 0,
            'usado'      => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $request->session()->put('registro_pendiente', [
            'name'       => $nombre,
            'email'      => $correo,
            'rol'        => $rol,
            'verificado' => false,
        ]);

        $html = "
            <div style='font-family: Arial, sans-serif; max-width: 500px; margin: auto;'>
                <h2 style='color: #1e4d2b;'>CLE APP — Verificación de registro</h2>
                <p>Hola <strong>" . e($nombre) . "</strong>,</p>
                <p>Tu código de verificación para completar tu registro es:</p>
                <div style='background: #e8f5e9; border: 1px solid #a5d6a7;
                            padding: 18px; text-align: center; border-radius: 8px;
                            font-size: 30px; font-weight: bold; letter-spacing: 8px;
                            color: #1b5e20;'>
                    {$codigo}
                </div>
                <p style='color: #555; margin-top: 15px;'>
                    Este código expira en <strong>10 minutos</strong>.<br>
                    Si no solicitaste este código, ignora este mensaje.
                </p>
            </div>
        ";

        Mail::html($html, function ($mensaje) use ($correo, $nombre) {
            $mensaje->to($correo, $nombre)
                ->subject('Código de verificación — CLE APP');
        });

        return response()->json([
            'mensaje' => 'Te enviamos un código de verificación de 6 dígitos a tu correo.',
            'email'   => $correo,
            'rol'     => $rol,
        ]);
    }

    // Paso 2 de registro: verifica el código de 6 dígitos
    public function verificarCodigoRegistro(Request $request)
    {
        $datos = $request->validate([
            'codigo' => ['required', 'digits:6'],
        ], [
            'codigo.required' => 'Por favor, ingrese el código de 6 dígitos.',
            'codigo.digits'   => 'El código debe tener exactamente 6 números.',
        ]);

        $pendiente = $request->session()->get('registro_pendiente');

        if (! $pendiente || empty($pendiente['email'])) {
            return response()->json(
                ['mensaje' => 'No hay un proceso de registro activo. Inicia nuevamente en el paso 1.'],
                422
            );
        }

        $correo = $pendiente['email'];

        $registroCodigo = DB::table('codigos_verificacion')
            ->where('email', $correo)
            ->where('tipo', 'registro')
            ->where('usado', false)
            ->orderByDesc('id')
            ->first();

        if (! $registroCodigo) {
            return response()->json(
                ['mensaje' => 'No se encontró un código activo. Solicita uno nuevo.'],
                422
            );
        }

        if (now()->greaterThan($registroCodigo->expira_at)) {
            DB::table('codigos_verificacion')
                ->where('id', $registroCodigo->id)
                ->update(['usado' => true, 'updated_at' => now()]);

            return response()->json(
                ['mensaje' => 'El código ha expirado. Solicita uno nuevo.'],
                422
            );
        }

        if ((int) $registroCodigo->intentos >= 5) {
            DB::table('codigos_verificacion')
                ->where('id', $registroCodigo->id)
                ->update(['usado' => true, 'updated_at' => now()]);

            return response()->json(
                ['mensaje' => 'Superaste el máximo de intentos. Solicita un código nuevo.'],
                422
            );
        }

        if (! Hash::check($datos['codigo'], $registroCodigo->codigo)) {
            DB::table('codigos_verificacion')
                ->where('id', $registroCodigo->id)
                ->increment('intentos', 1, ['updated_at' => now()]);

            return response()->json(
                ['mensaje' => 'El código ingresado es incorrecto.'],
                422
            );
        }

        DB::table('codigos_verificacion')
            ->where('id', $registroCodigo->id)
            ->update(['usado' => true, 'updated_at' => now()]);

        $pendiente['verificado'] = true;
        $request->session()->put('registro_pendiente', $pendiente);

        return response()->json([
            'mensaje' => 'Correo verificado correctamente. Ahora crea tu contraseña.',
        ]);
    }

    // Paso 3 de registro: guarda la contraseña y crea o activa el usuario con su rol
    public function guardarPasswordRegistro(Request $request)
    {
        $datos = $request->validate([
            'password'              => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.required'  => 'Por favor, especifique una contraseña.',
            'password.min'       => 'La contraseña debe tener al menos 6 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $pendiente = $request->session()->get('registro_pendiente');

        if (! $pendiente || empty($pendiente['verificado']) || empty($pendiente['email'])) {
            return response()->json(
                ['mensaje' => 'Primero debes verificar el código enviado a tu correo.'],
                422
            );
        }

        $correo = strtolower(trim($pendiente['email']));
        [$valido, $rol, $errorCorreo] = $this->clasificarCorreoRegistro($correo);

        if (! $valido) {
            return response()->json(['mensaje' => $errorCorreo], 422);
        }

        $usuario = DB::transaction(function () use ($correo, $pendiente, $rol, $datos) {
            $existente = User::where('email', $correo)->lockForUpdate()->first();

            if ($existente && ! empty($existente->password)) {
                return null;
            }

            if ($existente) {
                $existente->update([
                    'name'              => $pendiente['name'] ?? $existente->name,
                    'password'          => Hash::make($datos['password']),
                    'rol'               => $rol,
                    'activo'            => true,
                    'email_verified_at' => now(),
                ]);

                return $existente;
            }

            return User::create([
                'name'              => $pendiente['name'],
                'email'             => $correo,
                'password'          => Hash::make($datos['password']),
                'rol'               => $rol,
                'activo'            => true,
                'email_verified_at' => now(),
            ]);
        });

        if (! $usuario) {
            return response()->json(
                ['mensaje' => 'Este correo ya está registrado. Inicia sesión.'],
                422
            );
        }

        $request->session()->forget('registro_pendiente');

        return response()->json([
            'mensaje' => 'Registro completado correctamente. Ya puedes iniciar sesión.',
            'rol'     => $usuario->rol,
        ]);
    }


    public function enviarCodigoRecuperacion(Request $request)
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
        ], [
            'email.required' => 'Por favor, especifique su correo electrónico.',
            'email.email'    => 'Ingrese un correo electrónico válido.',
        ]);

        $email = strtolower(trim($datos['email']));
        $usuario = User::where('email', $email)->first();

        if (! $usuario) {
            return response()->json([
                'mensaje' => 'No encontramos ninguna cuenta registrada con ese correo.',
            ], 422);
        }

        if (isset($usuario->activo) && ! $usuario->activo) {
            return response()->json([
                'mensaje' => 'Esta cuenta está desactivada. Contacta al administrador.',
            ], 422);
        }

        $codigo = (string) random_int(100000, 999999);
        $expiraAt = now()->addMinutes(10);

        DB::table('codigos_verificacion')
            ->where('email', $email)
            ->where('tipo', 'recuperacion')
            ->where('usado', false)
            ->update(['usado' => true, 'updated_at' => now()]);

        DB::table('codigos_verificacion')->insert([
            'email'      => $email,
            'codigo'     => Hash::make($codigo),
            'tipo'       => 'recuperacion',
            'expira_at'  => $expiraAt,
            'intentos'   => 0,
            'usado'      => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $nombreSeguro = e($usuario->name ?? 'Usuario');

        $html = "
            <div style='font-family: Arial, sans-serif; max-width: 500px; margin: auto;'>
                <h2 style='color: #1e4d2b;'>CLE APP — Recuperación de contraseña</h2>
                <p>Hola <strong>{$nombreSeguro}</strong>,</p>
                <p>Tu código de verificación para restablecer tu contraseña es:</p>
                <div style='background: #e8f5e9; border: 1px solid #a5d6a7;
                            padding: 18px; text-align: center; border-radius: 8px;
                            font-size: 30px; font-weight: bold; letter-spacing: 8px;
                            color: #1b5e20;'>
                    {$codigo}
                </div>
                <p style='color: #555; margin-top: 15px;'>
                    Este código expira en <strong>10 minutos</strong>.<br>
                    Si no solicitaste este cambio, ignora este mensaje.
                </p>
            </div>
        ";

        Mail::html($html, function ($message) use ($email, $usuario) {
            $message->to($email, $usuario->name ?? null)
                ->subject('Código de recuperación — CLE APP');
        });

        return response()->json([
            'mensaje' => 'Código enviado a tu correo.',
            'email'   => $email,
        ]);
    }

    public function verificarCodigoRecuperacion(Request $request)
    {
        $datos = $request->validate([
            'email'  => ['required', 'email'],
            'codigo' => ['required', 'digits:6'],
        ], [
            'codigo.required' => 'Ingresa el código de 6 dígitos.',
            'codigo.digits'   => 'El código debe tener exactamente 6 dígitos.',
        ]);

        $email = strtolower(trim($datos['email']));
        $registro = DB::table('codigos_verificacion')
            ->where('email', $email)
            ->where('tipo', 'recuperacion')
            ->where('usado', false)
            ->orderByDesc('id')
            ->first();

        if (! $registro) {
            return response()->json(['mensaje' => 'No hay una solicitud activa para este correo.'], 422);
        }

        if (now()->greaterThan($registro->expira_at)) {
            DB::table('codigos_verificacion')
                ->where('id', $registro->id)
                ->update(['usado' => true, 'updated_at' => now()]);

            return response()->json(['mensaje' => 'El código ha expirado. Solicita uno nuevo.'], 422);
        }

        if ((int) $registro->intentos >= 5) {
            DB::table('codigos_verificacion')
                ->where('id', $registro->id)
                ->update(['usado' => true, 'updated_at' => now()]);

            return response()->json(['mensaje' => 'Demasiados intentos fallidos. Solicita un código nuevo.'], 422);
        }

        if (! Hash::check($datos['codigo'], $registro->codigo)) {
            DB::table('codigos_verificacion')
                ->where('id', $registro->id)
                ->increment('intentos', 1, ['updated_at' => now()]);

            return response()->json(['mensaje' => 'El código ingresado es incorrecto.'], 422);
        }

        return response()->json(['mensaje' => 'Código verificado correctamente.']);
    }

    public function guardarPasswordRecuperacion(Request $request)
    {
        $datos = $request->validate([
            'email'    => ['required', 'email'],
            'codigo'   => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'password.required'  => 'Escribe tu nueva contraseña.',
            'password.min'       => 'La contraseña debe tener al menos 6 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        $email = strtolower(trim($datos['email']));
        $registro = DB::table('codigos_verificacion')
            ->where('email', $email)
            ->where('tipo', 'recuperacion')
            ->where('usado', false)
            ->orderByDesc('id')
            ->first();

        if (! $registro || now()->greaterThan($registro->expira_at) || ! Hash::check($datos['codigo'], $registro->codigo)) {
            return response()->json(['mensaje' => 'La verificación expiró o no es válida.'], 422);
        }

        $usuario = User::where('email', $email)->first();
        if (! $usuario) {
            return response()->json(['mensaje' => 'Usuario no encontrado.'], 422);
        }

        $usuario->update([
            'password' => Hash::make($datos['password']),
        ]);

        DB::table('codigos_verificacion')
            ->where('id', $registro->id)
            ->update(['usado' => true, 'updated_at' => now()]);

        return response()->json(['mensaje' => 'Contraseña actualizada correctamente.']);
    }

    // Determina si el correo es válido para registro y qué rol le corresponde:
    // - Institucional + l<digitos>@dominio => 'alumno' (interno)
    // - Institucional otro formato => 'docente'
    // - Externo con proveedor común => 'alumno'
    private function clasificarCorreoRegistro(string $correo): array
    {
        $dominioInstitucional = strtolower((string) config('cle.dominio_institucional', 'cdconstitucion.tecnm.mx'));
        $partes = explode('@', $correo);

        if (count($partes) !== 2) {
            return [false, null, 'Ingresa un correo electrónico válido.'];
        }

        [$usuarioParte, $dominio] = $partes;

        if ($dominio === $dominioInstitucional) {
            if (preg_match('/^l\d+$/i', $usuarioParte)) {
                return [true, 'alumno', null];
            }

            if (preg_match('/^[a-z0-9._-]+$/i', $usuarioParte)) {
                return [true, 'docente', null];
            }

            return [false, null, 'El formato del correo institucional no es válido.'];
        }

        $dominiosExternosComunes = [
            'gmail.com',
            'hotmail.com',
            'outlook.com',
            'live.com',
            'yahoo.com',
            'yahoo.com.mx',
            'icloud.com',
        ];

        if (! in_array($dominio, $dominiosExternosComunes, true)) {
            return [
                false,
                null,
                'Para registro externo usa un correo personal de un proveedor común (Gmail, Outlook, Hotmail o iCloud).',
            ];
        }

        return [true, 'alumno', null];
    }
}
