<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Exceptions\HttpResponseException;

// Asignar nivel: el coordinador registra los niveles que un alumno ya trae de fuera del sistema
class AcreditacionController extends Controller
{

    // Lista de todas las cuentas de alumno, estén inscritas o no
    public function index()
    {
        $dominio = strtolower(config('cle.dominio_institucional'));

        $alumnos = DB::table('users')
            ->leftJoin('alumnos', 'alumnos.user_id', '=', 'users.id')
            ->leftJoin('alumnos_internos', 'alumnos_internos.alumno_id', '=', 'alumnos.id')
            ->leftJoin('carreras', 'carreras.id', '=', 'alumnos_internos.carrera_id')
            ->where('users.rol', 'alumno')
            ->where('users.activo', true)
            ->orderBy('users.name')
            ->get([
                'users.id',
                'users.name as nombre',
                'users.email as correo',
                'alumnos.id as alumno_id',
                'alumnos_internos.numero_control',
                'alumnos_internos.semestre',
                'carreras.nombre as carrera',
            ]);

        // Último nivel acreditado de cada alumno
        $ultimos = DB::table('acreditaciones')
            ->join('niveles', 'niveles.id', '=', 'acreditaciones.nivel_id')
            ->get(['acreditaciones.alumno_id', 'niveles.clave', 'niveles.nombre', 'niveles.orden'])
            ->groupBy('alumno_id')
            ->map(fn ($filas) => $filas->sortBy('orden')->last());

        // Inscripción en curso: no rechazada y sin resultado todavía (la más reciente de cada alumno)
        $enCurso = DB::table('inscripciones')
            ->where('estado', '<>', 'rechazada')
            ->where('resultado', 'pendiente')
            ->orderBy('id')
            ->get(['alumno_id', 'estado'])
            ->keyBy('alumno_id');

        // Niveles por tipo y orden, para buscar el que sigue
        $niveles = DB::table('niveles')->get()->keyBy(fn ($n) => "{$n->tipo}-{$n->orden}");

        $resultado = $alumnos->map(function ($a) use ($dominio, $ultimos, $enCurso, $niveles) {
            $ultimo = $ultimos->get($a->alumno_id);
            $curso = $enCurso->get($a->alumno_id);
            $tipo = str_ends_with(strtolower($a->correo), '@' . $dominio) ? 'interno' : 'externo';

            // Nivel que le toca: el siguiente al último acreditado
            $siguiente = $niveles->get($tipo . '-' . ((int) ($ultimo->orden ?? 0) + 1));

            return [
                'id'             => $a->id,
                'nombre'         => $a->nombre,
                'correo'         => $a->correo,
                'tipo'           => $tipo,
                'numero_control' => $a->numero_control,
                'semestre'       => $a->semestre,
                'carrera'        => $a->carrera,
                'ultimo_nivel'   => $ultimo ? "{$ultimo->clave} · {$ultimo->nombre}" : null,
                'nivel_actual'   => $siguiente ? "{$siguiente->clave} · {$siguiente->nombre}" : 'Terminó',
                'inscripcion'    => $curso ? $curso->estado : null,
            ];
        });

        return response()->json($resultado);
    }

    // Busca cuentas de alumno por nombre o correo
    public function buscar(Request $request)
    {
        $texto = trim((string) $request->query('q', ''));

        if (mb_strlen($texto) < 2) {
            return response()->json([]);
        }

        $usuarios = DB::table('users')
            ->where('rol', 'alumno')
            ->where('activo', true)
            ->where(function ($consulta) use ($texto) {
                $consulta->where('name', 'like', "%{$texto}%")
                         ->orWhere('email', 'like', "%{$texto}%");
            })
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'name', 'email']);

        $dominio = strtolower(config('cle.dominio_institucional'));

        $resultado = $usuarios->map(function ($u) use ($dominio) {
            $ultimo = DB::table('acreditaciones')
                ->join('alumnos', 'alumnos.id', '=', 'acreditaciones.alumno_id')
                ->join('niveles', 'niveles.id', '=', 'acreditaciones.nivel_id')
                ->where('alumnos.user_id', $u->id)
                ->orderByDesc('niveles.orden')
                ->first(['niveles.clave', 'niveles.nombre']);

            return [
                'id'           => $u->id,
                'nombre'       => $u->name,
                'correo'       => $u->email,
                'tipo'         => str_ends_with(strtolower($u->email), '@' . $dominio) ? 'interno' : 'externo',
                'ultimo_nivel' => $ultimo ? "{$ultimo->clave} · {$ultimo->nombre}" : null,
            ];
        });

        return response()->json($resultado);
    }

    // Asigna el nivel que el alumno va a cursar: acredita todos los anteriores
    public function asignar(Request $request, int $usuario)
    {
        $datos = $request->validate(
            [
                'nivel_id' => ['required', 'integer', 'exists:niveles,id'],
                'origen'   => ['required', 'in:examen,carga_inicial'],
            ],
            [
                'nivel_id.required' => 'Elige el nivel.',
                'nivel_id.exists'   => 'El nivel elegido no existe.',
                'origen.required'   => 'Elige el origen.',
                'origen.in'         => 'El origen no es válido.',
            ]
        );

        return DB::transaction(function () use ($usuario, $datos) {
            $cuenta = DB::table('users')
                ->where('id', $usuario)
                ->where('rol', 'alumno')
                ->lockForUpdate()
                ->first();

            if (! $cuenta) {
                $this->fallo('La cuenta del alumno no existe.', 404);
            }

            $nivel = DB::table('niveles')->where('id', $datos['nivel_id'])->first();

            // El correo decide el tipo, igual que en el formulario del alumno
            $dominio = strtolower(config('cle.dominio_institucional'));
            $tipo = str_ends_with(strtolower($cuenta->email), '@' . $dominio) ? 'interno' : 'externo';

            if ($nivel->tipo !== $tipo) {
                $this->fallo("Ese nivel es de tipo {$nivel->tipo} y el alumno es {$tipo}.");
            }

            // Si todavía no tenía registro de alumno, se crea aquí
            $alumno = DB::table('alumnos')->where('user_id', $cuenta->id)->lockForUpdate()->first();

            if ($alumno) {
                $alumnoId = $alumno->id;
            } else {
                $alumnoId = DB::table('alumnos')->insertGetId([
                    'user_id' => $cuenta->id,
                    'tipo'    => $tipo,
                    'nombre'  => $cuenta->name,
                    'correo'  => $cuenta->email,
                ]);
            }

            // Si ya está en un grupo (pendiente o aceptado) sin terminar, ya no se le puede mover el nivel
            $enCurso = DB::table('inscripciones')
                ->where('alumno_id', $alumnoId)
                ->where('estado', '<>', 'rechazada')
                ->where('resultado', 'pendiente')
                ->exists();

            if ($enCurso) {
                $this->fallo('El alumno ya tiene una inscripción en curso. Asigna el nivel antes de que se inscriba.');
            }

            // No se le baja de nivel
            $ultimo = (int) DB::table('acreditaciones')
                ->join('niveles', 'niveles.id', '=', 'acreditaciones.nivel_id')
                ->where('acreditaciones.alumno_id', $alumnoId)
                ->max('niveles.orden');

            if ($ultimo >= $nivel->orden) {
                $this->fallo('El alumno ya tiene acreditado ese nivel o uno mayor.');
            }

            // Acredita todos los niveles anteriores del mismo tipo (los que ya tenga se ignoran)
            $filas = DB::table('niveles')
                ->where('tipo', $nivel->tipo)
                ->where('orden', '<', $nivel->orden)
                ->pluck('id')
                ->map(fn ($id) => [
                    'alumno_id' => $alumnoId,
                    'nivel_id'  => $id,
                    'origen'    => $datos['origen'],
                ])
                ->all();

            if ($filas) {
                DB::table('acreditaciones')->insertOrIgnore($filas);
            }

            return response()->json([
                'message' => "Listo: {$nivel->clave} · {$nivel->nombre} será su siguiente nivel.",
            ]);
        });
    }

    // Corta el proceso con un mensaje que la pantalla puede mostrar
    private function fallo(string $mensaje, int $codigo = 422): never
    {
        throw new HttpResponseException(response()->json(['message' => $mensaje], $codigo));
    }
}