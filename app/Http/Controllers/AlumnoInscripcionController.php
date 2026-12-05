<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Exceptions\HttpResponseException;

// Formulario de inscripción del alumno
class AlumnoInscripcionController extends Controller
{
    public function formulario(Request $request)
    {
        $usuario = $request->user();
        $tipo = $request->query('tipo') === 'externo' ? 'externo' : 'interno';

        $correo = strtolower($usuario->email);
        $dominio = strtolower(config('cle.dominio_institucional'));
        $institucional = str_ends_with($correo, '@' . $dominio);

        // El correo institucional trae el número de control: L + número
        $controlSugerido = null;
        if ($institucional && preg_match('/^l(\d+)@/', $correo, $m)) {
            $controlSugerido = $m[1];
        }

        // Interno solo con correo institucional; externo solo con correo personal
        $permitido = ($tipo === 'interno') === $institucional;
        $motivo = null;
        if (! $permitido) {
            $motivo = $tipo === 'interno'
                ? "Para registrarte como estudiante interno debes usar tu correo institucional (@{$dominio})."
                : 'Los estudiantes externos no pueden usar un correo institucional. Si ya terminaste tu carrera, '
                  . 'crea una cuenta nueva con un correo personal y pide a la coordinación que pase tu historial.';
        }

        $hoy = now()->toDateString();

        // Periodo con la inscripción abierta para ese tipo
        $periodo = DB::table('periodos')
            ->where("insc_{$tipo}s_inicio", '<=', $hoy)
            ->where("insc_{$tipo}s_fin", '>=', $hoy)
            ->orderByDesc('fecha_inicio')
            ->first();

        // Datos del alumno, si ya los había capturado antes
        $alumno = DB::table('alumnos')
            ->leftJoin('alumnos_internos', 'alumnos_internos.alumno_id', '=', 'alumnos.id')
            ->where('alumnos.user_id', $usuario->id)
            ->select(
                'alumnos.id', 'alumnos.tipo', 'alumnos.nombre', 'alumnos.celular',
                'alumnos_internos.numero_control', 'alumnos_internos.semestre', 'alumnos_internos.carrera_id'
            )
            ->first();

        $respuesta = [
            'tipo'                 => $tipo,
            'permitido'            => $permitido,
            'motivo'               => $motivo,
            'correo_institucional' => $institucional,
            'abierto'              => (bool) $periodo,
            'periodo'              => $periodo ? ['id' => $periodo->id, 'nombre' => $periodo->nombre] : null,
            'correo'               => $usuario->email,
            'nombre'               => $alumno->nombre ?? $usuario->name,
            'control_sugerido'     => $controlSugerido,
            'alumno'               => $alumno,
            'inscripcion'          => null,
            'nivel'                => null,
            'horarios'             => [],
            'carreras'             => DB::table('carreras')->where('activo', true)->orderBy('nombre')->get(['id', 'nombre']),
        ];

        if (! $permitido || ! $periodo) {
            return response()->json($respuesta);
        }

        // ¿Ya está inscrito en este periodo?
        if ($alumno) {
            $respuesta['inscripcion'] = DB::table('inscripciones')
                ->join('grupos', 'grupos.id', '=', 'inscripciones.grupo_id')
                ->join('niveles', 'niveles.id', '=', 'grupos.nivel_id')
                ->where('inscripciones.alumno_id', $alumno->id)
                ->where('inscripciones.periodo_id', $periodo->id)
                ->where('inscripciones.estado', '<>', 'rechazada')
                ->select(
                    'inscripciones.estado', 'niveles.clave', 'niveles.nombre as nivel',
                    'grupos.salon', 'grupos.hora_inicio', 'grupos.hora_fin'
                )
                ->first();
        }

        // Nivel que le toca: el siguiente al último acreditado (internos y externos cuentan igual)
        $ultimo = 0;
        if ($alumno) {
            $ultimo = (int) DB::table('acreditaciones')
                ->join('niveles', 'niveles.id', '=', 'acreditaciones.nivel_id')
                ->where('acreditaciones.alumno_id', $alumno->id)
                ->max('niveles.orden');
        }

        $nivel = DB::table('niveles')
            ->where('tipo', $tipo)
            ->where('orden', $ultimo + 1)
            ->first(['id', 'clave', 'nombre']);

        $respuesta['nivel'] = $nivel;

        // Horarios de ese nivel que todavía tienen lugar (se suman los salones de la misma hora)
        if ($nivel) {
            $respuesta['horarios'] = DB::table('grupos')
                ->where('periodo_id', $periodo->id)
                ->where('nivel_id', $nivel->id)
                ->where('activo', true)
                ->select(
                    'hora_inicio',
                    'hora_fin',
                    DB::raw("SUM(CAST(cupo AS SIGNED) - (SELECT COUNT(*) FROM inscripciones WHERE inscripciones.grupo_id = grupos.id AND inscripciones.estado <> 'rechazada')) as disponibles")
                )
                ->groupBy('hora_inicio', 'hora_fin')
                ->havingRaw('disponibles > 0')
                ->orderBy('hora_inicio')
                ->get();
        }

        return response()->json($respuesta);
    }
    
    // Guarda la inscripción del alumno
    public function guardar(Request $request)
    {
        $usuario = $request->user();

        $correo = strtolower($usuario->email);
        $dominio = strtolower(config('cle.dominio_institucional'));
        $institucional = str_ends_with($correo, '@' . $dominio);

        // El correo decide el tipo: institucional es interno y personal es externo
        $tipo = 'externo';
        if ($institucional) {
            $tipo = 'interno';
        }

        $reglas = [
            'nombre'      => ['required', 'string', 'max:150'],
            'celular'     => ['nullable', 'string', 'max:15'],
            'nivel_id'    => ['required', 'integer'],
            'hora_inicio' => ['required', 'string'],
        ];

        if ($tipo === 'interno') {
            $reglas['numero_control'] = ['required', 'string', 'max:10'];
            $reglas['semestre']       = ['required', 'integer', 'between:1,12'];
            $reglas['carrera_id']     = ['required', 'integer', 'exists:carreras,id'];
        }

        // El externo siempre paga: la referencia y el comprobante son obligatorios
        if ($tipo === 'externo') {
            $reglas['referencia_pago'] = ['required', 'string', 'max:50'];
            $reglas['comprobante']     = ['required', 'image', 'mimes:jpg,jpeg,png', 'max:4096'];
        }

        $datos = $request->validate($reglas, $this->mensajes(), $this->atributos());
        $hoy = now()->toDateString();
        $ruta = null;

        try {
            return DB::transaction(function () use ($request, $usuario, $tipo, $datos, $hoy, &$ruta) {
                // 1. Que su inscripción esté abierta
                $periodo = DB::table('periodos')
                    ->where("insc_{$tipo}s_inicio", '<=', $hoy)
                    ->where("insc_{$tipo}s_fin", '>=', $hoy)
                    ->orderByDesc('fecha_inicio')
                    ->first();

                if (! $periodo) {
                    $this->fallo('Las inscripciones de este tipo no están abiertas por el momento.');
                }

                // 2. Crear o actualizar su registro de alumno
                $alumno = DB::table('alumnos')
                    ->where('user_id', $usuario->id)
                    ->lockForUpdate()
                    ->first();

                if ($alumno) {
                    $alumnoId = $alumno->id;
                    DB::table('alumnos')->where('id', $alumnoId)->update([
                        'tipo'    => $tipo,
                        'nombre'  => $datos['nombre'],
                        'celular' => $datos['celular'] ?? null,
                    ]);
                } else {
                    $alumnoId = DB::table('alumnos')->insertGetId([
                        'user_id' => $usuario->id,
                        'tipo'    => $tipo,
                        'nombre'  => $datos['nombre'],
                        'correo'  => $usuario->email,
                        'celular' => $datos['celular'] ?? null,
                    ]);
                }

                // Datos que solo tienen los internos
                if ($tipo === 'interno') {
                    $repetido = DB::table('alumnos_internos')
                        ->where('numero_control', $datos['numero_control'])
                        ->where('alumno_id', '<>', $alumnoId)
                        ->exists();

                    if ($repetido) {
                        $this->fallo('Ese número de control ya está registrado en otra cuenta.');
                    }

                    DB::table('alumnos_internos')->updateOrInsert(
                        ['alumno_id' => $alumnoId],
                        [
                            'numero_control' => $datos['numero_control'],
                            'semestre'       => $datos['semestre'],
                            'carrera_id'     => $datos['carrera_id'],
                        ]
                    );
                }

                // 3. Que no esté ya inscrito en este periodo
                $yaInscrito = DB::table('inscripciones')
                    ->where('alumno_id', $alumnoId)
                    ->where('periodo_id', $periodo->id)
                    ->where('estado', '<>', 'rechazada')
                    ->exists();

                if ($yaInscrito) {
                    $this->fallo('Ya tienes una inscripción en este periodo.');
                }

                // 4. El nivel lo calcula el servidor, no lo que mande el navegador
                $ultimo = (int) DB::table('acreditaciones')
                    ->join('niveles', 'niveles.id', '=', 'acreditaciones.nivel_id')
                    ->where('acreditaciones.alumno_id', $alumnoId)
                    ->max('niveles.orden');

                $nivel = DB::table('niveles')
                    ->where('tipo', $tipo)
                    ->where('orden', $ultimo + 1)
                    ->first();

                if (! $nivel || (int) $datos['nivel_id'] !== (int) $nivel->id) {
                    $this->fallo('El nivel elegido no corresponde a tu avance.');
                }

                // 5. Grupo de esa hora con lugar: se llena primero el salón que ya tiene más alumnos
                $grupos = DB::table('grupos')
                    ->where('periodo_id', $periodo->id)
                    ->where('nivel_id', $nivel->id)
                    ->where('activo', true)
                    ->where('hora_inicio', $datos['hora_inicio'])
                    ->orderBy('salon')
                    ->lockForUpdate()
                    ->get();

                $elegido = null;
                $mayor = -1;

                foreach ($grupos as $g) {
                    $inscritos = DB::table('inscripciones')
                        ->where('grupo_id', $g->id)
                        ->where('estado', '<>', 'rechazada')
                        ->count();

                    if ($inscritos < $g->cupo && $inscritos > $mayor) {
                        $elegido = $g;
                        $mayor = $inscritos;
                    }
                }

                if (! $elegido) {
                    $this->fallo('Ese horario ya se llenó. Elige otro, por favor.');
                }

                // 6. Crear la inscripción: el interno queda aceptado y el externo pendiente de revisión de pago
                $estado = $tipo === 'interno' ? 'aceptada' : 'pendiente';

                $inscripcionId = DB::table('inscripciones')->insertGetId([
                    'alumno_id'  => $alumnoId,
                    'grupo_id'   => $elegido->id,
                    'periodo_id' => $periodo->id,
                    'estado'     => $estado,
                ]);

                $mensaje = 'Tu inscripción fué aceptada.';

                // 7. Pago del externo: el comprobante va a una carpeta privada
                if ($tipo === 'externo') {
                    $ruta = $request->file('comprobante')->store('comprobantes');

                    DB::table('pagos')->insert([
                        'inscripcion_id'   => $inscripcionId,
                        'referencia'       => $datos['referencia_pago'],
                        'comprobante_ruta' => $ruta,
                    ]);

                    $mensaje = 'Tu solicitud quedó registrada. La coordinación revisará tu pago.';
                }

                return response()->json(['message' => $mensaje]);
            });
        } catch (\Throwable $e) {
            // Si algo falló después de guardar el comprobante, no lo dejamos suelto
            if ($ruta) {
                Storage::delete($ruta);
            }
            throw $e;
        }
    }

    // Corta el proceso con un mensaje que el formulario puede mostrar
    private function fallo(string $mensaje): never
    {
        throw new HttpResponseException(response()->json(['message' => $mensaje], 422));
    }

}
