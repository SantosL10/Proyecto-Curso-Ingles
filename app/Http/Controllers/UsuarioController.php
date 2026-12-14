<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UsuarioController extends Controller
{
    public function index()
    {
        $usuarios = User::select('id', 'name', 'email', 'rol', 'activo')
            ->orderBy('name')
            ->get();

        return response()->json([
            'usuarios'        => $usuarios,
            'usuario_actual'  => auth()->id(),
            'existe_admin'    => User::where('rol', 'admin')->exists(),
        ]);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'name'     => 'required|string|max:150',
            'email'    => 'required|email|max:150|unique:users,email',
            'rol'      => 'required|in:consulta,docente,alumno',
        ], $this->mensajes(), $this->atributos());

        // El acceso debe corresponder al tipo de correo institucional
        $error = $this->revisarRolConCorreo($datos['email'], $datos['rol']);
        if ($error) {
            return response()->json(['message' => $error], 422);
        }

        // Refuerzo de seguridad: nunca permitir crear un segundo admin desde este endpoint
        if ($datos['rol'] === 'admin' && User::where('rol', 'admin')->exists()) {
            return response()->json([
                'message' => 'Ya existe un administrador en el sistema. Solo se permite uno.'
            ], 422);
        }

        $datos['activo'] = $datos['activo'] ?? true;
        $usuario = User::create($datos);

        return response()->json([
            'message' => 'Usuario creado correctamente.',
            'usuario' => $usuario,
        ], 201);
    }

    public function cambiarEstado(User $usuario)
    {
        if ((int) $usuario->id === (int) auth()->id()) {
            return response()->json([
                'message' => 'No puedes desactivar tu propio usuario.'
            ], 422);
        }

        $usuario->activo = ! $usuario->activo;
        $usuario->save();

        $estadoTexto = $usuario->activo ? 'activado' : 'desactivado';

        return response()->json([
            'message' => "Usuario {$estadoTexto} correctamente.",
            'usuario' => $usuario,
        ]);
    }

    public function update(Request $request, User $usuario)
    {
        $datos = $request->validate([
            'name'     => 'required|string|max:150',
            'email'    => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($usuario->id)],
        ], $this->mensajes(), $this->atributos());

        // Al editar el rol no cambia, pero el correo sí: se revisa contra el rol actual
        // (el admin queda fuera para que pueda cambiar su propio correo)
        if ($usuario->rol !== 'admin') {
            $error = $this->revisarRolConCorreo($datos['email'], $usuario->rol);
            if ($error) {
                return response()->json(['message' => $error], 422);
            }
        }

        $usuario->update($datos);

        return response()->json([
            'message' => 'Usuario actualizado correctamente.',
            'usuario' => $usuario,
        ]);
    }

    // Revisa que el acceso corresponda al tipo de correo institucional
    private function revisarRolConCorreo(string $email, string $rol): ?string
    {
        $email = strtolower($email);
        $dominio = strtolower(config('cle.dominio_institucional'));

        // Correo personal: sin restricción
        if (! str_ends_with($email, '@' . $dominio)) {
            return null;
        }

        $esEstudiante = preg_match('/^l\d+@/', $email) === 1;

        if ($esEstudiante && $rol !== 'alumno') {
            return 'Un correo con formato de estudiante solo puede tener acceso de alumno.';
        }

        if (! $esEstudiante && $rol === 'alumno') {
            return 'Un correo institucional que no es de estudiante no puede tener acceso de alumno.';
        }

        return null;
    }

    private function mensajes(): array
    {
        return [
            'required' => 'Por favor, especifique :attribute.',
            'email'    => 'El campo :attribute debe ser un correo válido.',
            'min'      => 'El campo :attribute debe tener al menos :min caracteres.',
            'max'      => 'El campo :attribute no debe superar :max caracteres.',
            'unique'   => ':attribute ya está registrado.',
            'in'       => 'El :attribute seleccionado no es válido.',
        ];
    }

    private function atributos(): array
    {
        return [
            'name'     => 'el nombre completo',
            'email'    => 'el correo electrónico',
            'password' => 'la contraseña',
            'rol'      => 'el acceso',
        ];
    }
}