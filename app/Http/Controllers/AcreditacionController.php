<?php

namespace App\Http\Controllers;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Asignar nivel: el coordinador registra los niveles que un alumno ya trae de fuera del sistema
class AcreditacionController extends Controller
{
    // Días que dura el plazo para asignar nivel a los internos
    private const DIAS_ASIGNAR_NIVEL = 14;

    // Lista de todas las cuentas de alumno, estén inscritas o no
    public function index()
    {
        $dominio = strtolower(config('cle.dominio_institucional'));
        $hoy = now()->toDateString();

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

        // Plazo para asignar nivel a los internos (2 semanas desde que abre su inscripción)
        $plazo = $this->plazoAbierto($hoy);
        $mensajePlazo = $plazo ? null : $this->mensajePlazo($hoy);

        $resultado = $alumnos->map(function ($a) use ($dominio, $ultimos, $enCurso, $niveles, $plazo, $mensajePlazo) {
            $ultimo = $ultimos->get($a->alumno_id);
            $curso = $enCurso->get($a->alumno_id);
            $tipo = str_ends_with(strtolower($a->correo), '@' . $dominio) ? 'interno' : 'externo';

            // Nivel que le toca: el siguiente al último acreditado
            $siguiente = $niveles->get($tipo . '-' . ((int) ($ultimo->orden ?? 0) + 1));

            // ¿Se le puede asignar nivel? No si ya está inscrito; a los internos, solo dentro del plazo
            $puede = true;
            $bloqueo = null;

            if ($curso) {
                $puede = false;
                $bloqueo = 'Ya está inscrito, no se le puede asignar nivel';
            } elseif ($tipo === 'interno' && ! $plazo) {
                $puede = false;
                $bloqueo = $mensajePlazo;
            }

            return [
                'id'                  => $a->id,
                'nombre'              => $a->nombre,
                'correo'              => $a->correo,
                'tipo'                => $tipo,
                'numero_control'      => $a->numero_control,
                'semestre'            => $a->semestre,
                'carrera'             => $a->carrera,
                'ultimo_nivel'        => $ultimo ? "{$ultimo->clave} · {$ultimo->nombre}" : null,
                'nivel_actual'        => $siguiente ? "{$siguiente->clave} · {$siguiente->nombre}" : 'Terminó',
                'inscripcion'         => $curso ? $curso->estado : null,
                'puede_asignar_nivel' => $puede,
                'motivo_bloqueo'      => $bloqueo,
                'asignar_hasta'       => $tipo === 'interno' && $plazo ? $plazo['hasta'] : null,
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
                'nivel_id.required' => 'Por favor, seleccione un nivel.',
                'nivel_id.integer'  => 'El nivel elegido no es válido.',
                'nivel_id.exists'   => 'El nivel elegido no existe.',
                'origen.required'   => 'Por favor, seleccione el origen.',
                'origen.in'         => 'El origen seleccionado no es válido.',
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

            if (! $cuenta->activo) {
                $this->fallo('La cuenta del alumno está inactiva.');
            }

            $nivel = DB::table('niveles')->where('id', $datos['nivel_id'])->first();

            // El correo decide el tipo, igual que en el formulario del alumno
            $dominio = strtolower(config('cle.dominio_institucional'));
            $tipo = str_ends_with(strtolower($cuenta->email), '@' . $dominio) ? 'interno' : 'externo';

            if ($nivel->tipo !== $tipo) {
                $this->fallo("Ese nivel es de tipo {$nivel->tipo} y el alumno es {$tipo}.");
            }

            // A los internos solo se les asigna nivel dentro de las 2 semanas desde que abre su inscripción
            if ($tipo === 'interno' && ! $this->plazoAbierto(now()->toDateString())) {
                $this->fallo($this->mensajePlazo(now()->toDateString()));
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

    // Primer y último día del plazo para asignar nivel a los internos de un periodo:
    // 2 semanas (14 días, contando el primero) desde que abre la inscripción de internos
    private function ventanaAsignacion(object $periodo): ?array
    {
        if ($periodo->insc_internos_inicio) {
            $desde = Carbon::parse($periodo->insc_internos_inicio);

            return [$desde->toDateString(), $desde->copy()->addDays(self::DIAS_ASIGNAR_NIVEL - 1)->toDateString()];
        }

        return null;

        // ALTERNATIVA (comentada, por si se necesita): contar las 2 semanas desde que inicia el periodo.
        // Para usarla, borra el bloque de arriba y descomenta estas líneas:
        // $desde = Carbon::parse($periodo->fecha_inicio);
        // return [$desde->toDateString(), $desde->copy()->addDays(self::DIAS_ASIGNAR_NIVEL - 1)->toDateString()];
    }

    // El plazo que incluye el día de hoy (de un periodo no concluido), o null si no hay
    private function plazoAbierto(string $hoy): ?array
    {
        $periodos = DB::table('periodos')->whereNull('concluido_at')->orderByDesc('fecha_inicio')->get();

        foreach ($periodos as $p) {
            $ventana = $this->ventanaAsignacion($p);

            if ($ventana && $hoy >= $ventana[0] && $hoy <= $ventana[1]) {
                return ['periodo' => $p->nombre, 'desde' => $ventana[0], 'hasta' => $ventana[1]];
            }
        }

        return null;
    }

    // Texto que explica por qué hoy no se puede asignar nivel a un interno
    private function mensajePlazo(string $hoy): string
    {
        $ventanas = DB::table('periodos')
            ->whereNull('concluido_at')
            ->get()
            ->map(fn ($p) => $this->ventanaAsignacion($p))
            ->filter()
            ->sortBy(fn ($v) => $v[0])
            ->values();

        $proxima = $ventanas->first(fn ($v) => $v[0] > $hoy);

        if ($proxima) {
            return 'El plazo para asignar nivel a los internos abre el ' . Carbon::parse($proxima[0])->format('d/m/Y') . '.';
        }

        $ultima = $ventanas->last();

        if ($ultima) {
            return 'El plazo para asignar nivel a los internos terminó el ' . Carbon::parse($ultima[1])->format('d/m/Y') . '.';
        }

        return 'Todavía no hay fechas de inscripción de internos: el plazo para asignar nivel se cuenta desde que abre.';
    }

    // Corta el proceso con un mensaje que la pantalla puede mostrar
    private function fallo(string $mensaje, int $codigo = 422): never
    {
        throw new HttpResponseException(response()->json(['message' => $mensaje], $codigo));
    }
}