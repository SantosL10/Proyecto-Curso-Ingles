<?php

namespace App\Http\Controllers;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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

        // Periodo con la inscripción abierta; los externos se inscriben a un subperiodo
        [$periodo, $subperiodo] = $this->inscripcionAbierta($tipo, $hoy);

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
            'subperiodo'           => $subperiodo ? ['id' => $subperiodo->id, 'numero' => $subperiodo->numero] : null,
            'bloqueo'              => null,
            'correo'               => $usuario->email,
            'nombre'               => $alumno->nombre ?? $usuario->name,
            'control_sugerido'     => $controlSugerido,
            'alumno'               => $alumno,
            'inscripcion'          => null,
            'inscrito'             => false,
            'nivel'                => null,
            'horarios'             => [],
            'carreras'             => DB::table('carreras')->where('activo', true)->orderBy('nombre')->get(['id', 'nombre']),
        ];

        // Después de la primera inscripción, semestre y carrera ya no se cambian
        $respuesta['datos_fijos'] = $this->datosFijos($alumno->id ?? null, $tipo);

        if (! $permitido || ! $periodo) {
            return response()->json($respuesta);
        }

        // ¿Ya está inscrito en este periodo (interno) o en este subperiodo (externo)?
        if ($alumno) {
            $consulta = DB::table('inscripciones')
                ->join('grupos', 'grupos.id', '=', 'inscripciones.grupo_id')
                ->join('niveles', 'niveles.id', '=', 'grupos.nivel_id')
                ->where('inscripciones.alumno_id', $alumno->id)
                ->where('inscripciones.periodo_id', $periodo->id)
                ->where('inscripciones.estado', '<>', 'rechazada');

            if ($subperiodo) {
                $consulta->where('inscripciones.subperiodo_id', $subperiodo->id);
            }

            $inscripcionActual = $consulta
                ->select(
                    'inscripciones.estado', 'niveles.id as nivel_id', 'niveles.clave', 'niveles.nombre as nivel',
                    'grupos.salon', 'grupos.hora_inicio', 'grupos.hora_fin'
                )
                ->first();

            $respuesta['inscripcion'] = $inscripcionActual;
            $respuesta['inscrito'] = (bool) $inscripcionActual;

            // Si tiene un curso sin resultado, todavía no puede inscribirse a otro:
            // su nivel se calcula con lo que ya acreditó
            if (! $respuesta['inscripcion']) {
                $pendiente = $this->inscripcionSinResultado($alumno->id);

                if ($pendiente) {
                    $respuesta['bloqueo'] = $this->mensajeSinResultado($pendiente);
                    return response()->json($respuesta);
                }
            }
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
        if ($nivel && ! $respuesta['inscrito']) {
            $horarios = DB::table('grupos')
                ->where('periodo_id', $periodo->id)
                ->where('nivel_id', $nivel->id)
                ->where('activo', true);

            // Los grupos de externos son de un subperiodo
            if ($subperiodo) {
                $horarios->where('subperiodo_id', $subperiodo->id);
            }

            $respuesta['horarios'] = $horarios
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

    // Guarda la inscripción del alumno (o solo el celular si ya está inscrito)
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

        $hoy = now()->toDateString();

        // Revisar si ya está inscrito en este periodo (interno) o subperiodo (externo)
        [$periodoAbierto, $subperiodoAbierto] = $this->inscripcionAbierta($tipo, $hoy);
        $alumnoExistente = DB::table('alumnos')->where('user_id', $usuario->id)->first();

        $yaInscrito = false;
        if ($alumnoExistente && $periodoAbierto) {
            $consultaInscrita = DB::table('inscripciones')
                ->where('alumno_id', $alumnoExistente->id)
                ->where('periodo_id', $periodoAbierto->id)
                ->where('estado', '<>', 'rechazada');

            if ($subperiodoAbierto) {
                $consultaInscrita->where('subperiodo_id', $subperiodoAbierto->id);
            }

            $yaInscrito = $consultaInscrita->exists();
        }

        $sinResultado = $alumnoExistente && $this->inscripcionSinResultado($alumnoExistente->id);

        // Inscrito o esperando calificación: solo se permite actualizar el celular;
        // cualquier otro campo enviado se ignora y no se modifica en BD.
        if ($yaInscrito || $sinResultado) {
            $datosCelular = $request->validate(
                ['celular' => ['nullable', 'regex:/^[0-9 ]{10,15}$/']],
                $this->mensajes(),
                $this->atributos()
            );

            DB::table('alumnos')
                ->where('id', $alumnoExistente->id)
                ->update([
                    'celular' => $datosCelular['celular'] ?? null,
                ]);

            return response()->json(['message' => 'Número de celular actualizado correctamente.']);
        }

        $fijos = $this->datosFijos($alumnoExistente->id ?? null, $tipo);

        $reglas = [
            'celular'     => ['nullable', 'regex:/^[0-9 ]{10,15}$/'],
            'nivel_id'    => ['required', 'integer'],
            'hora_inicio' => ['required', 'string'],
        ];

        // Estos datos solo se capturan en la primera inscripción
        if (! $fijos) {
            $reglas['nombre'] = ['required', 'string', 'max:150'];

            if ($tipo === 'interno') {
                $reglas['numero_control'] = ['required', 'string', 'max:10'];
                $reglas['semestre']       = ['required', 'integer', 'between:1,12'];
                $reglas['carrera_id']     = ['required', 'integer', 'exists:carreras,id'];
            }
        }

        // El externo siempre paga: la referencia y el comprobante son obligatorios
        if ($tipo === 'externo') {
            $reglas['referencia_pago'] = ['required', 'string', 'max:50'];
            $reglas['comprobante']     = ['required', 'image', 'mimes:jpg,jpeg,png', 'max:4096'];
        }

        $datos = $request->validate($reglas, $this->mensajes(), $this->atributos());
        $ruta = null;

        try {
            return DB::transaction(function () use ($request, $usuario, $tipo, $datos, $hoy, $fijos, &$ruta) {
                // 1. Que su inscripción esté abierta (el externo, en un subperiodo)
                [$periodo, $subperiodo] = $this->inscripcionAbierta($tipo, $hoy);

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
                    $cambios = ['tipo' => $tipo, 'celular' => $datos['celular'] ?? null];

                    if (! $fijos) {
                        $cambios['nombre'] = $datos['nombre'];
                    }

                    DB::table('alumnos')->where('id', $alumnoId)->update($cambios);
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
                if ($tipo === 'interno' && ! $fijos) {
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

                // 3. Que no esté ya inscrito en este periodo (interno) o subperiodo (externo)
                $consulta = DB::table('inscripciones')
                    ->where('alumno_id', $alumnoId)
                    ->where('periodo_id', $periodo->id)
                    ->where('estado', '<>', 'rechazada');

                if ($subperiodo) {
                    $consulta->where('subperiodo_id', $subperiodo->id);
                }

                if ($consulta->exists()) {
                    $this->fallo($subperiodo
                        ? 'Ya tienes una inscripción en este subperiodo.'
                        : 'Ya tienes una inscripción en este periodo.');
                }

                // Y que no tenga otro curso sin resultado: su nivel depende de lo que ya acreditó
                $pendiente = $this->inscripcionSinResultado($alumnoId);

                if ($pendiente) {
                    $this->fallo($this->mensajeSinResultado($pendiente));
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
                $consultaGrupos = DB::table('grupos')
                    ->where('periodo_id', $periodo->id)
                    ->where('nivel_id', $nivel->id)
                    ->where('activo', true)
                    ->where('hora_inicio', $datos['hora_inicio']);

                // Los grupos de externos son de un subperiodo
                if ($subperiodo) {
                    $consultaGrupos->where('subperiodo_id', $subperiodo->id);
                }

                $grupos = $consultaGrupos
                    ->orderBy('salon')
                    ->lockForUpdate()
                    ->get();

                $elegido = null;
                $mayor = -1;

                foreach ($grupos as $g) {
                    $inscritos = DB::table('inscripciones')
                        ->where('grupo_id', $g->id)
                        ->where('estado', '<>', 'rechazada')
                        ->lockForUpdate() 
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
                    'alumno_id'     => $alumnoId,
                    'grupo_id'      => $elegido->id,
                    'periodo_id'    => $periodo->id,
                    'subperiodo_id' => $subperiodo?->id,
                    'estado'        => $estado,
                ]);

                $mensaje = 'Tu inscripción fue aceptada.';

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

    // ¿Sus datos ya quedaron fijos por una inscripción anterior?
    private function datosFijos(?int $alumnoId, string $tipo): bool
    {
        if (! $alumnoId) {
            return false;
        }

        $yaCurso = DB::table('inscripciones')
            ->where('alumno_id', $alumnoId)
            ->where('estado', '<>', 'rechazada')
            ->exists();

        if (! $yaCurso) {
            return false;
        }

        return $tipo !== 'interno'
            || DB::table('alumnos_internos')->where('alumno_id', $alumnoId)->exists();
    }

    // Periodo con la inscripción abierta hoy. Para internos es el periodo;
    // para externos es un subperiodo (se devuelve también su periodo). Un periodo o subperiodo concluido no cuenta.
    private function inscripcionAbierta(string $tipo, string $hoy): array
    {
        if ($tipo === 'interno') {
            $periodo = DB::table('periodos')
                ->whereNull('concluido_at')
                ->where('insc_internos_inicio', '<=', $hoy)
                ->where('insc_internos_fin', '>=', $hoy)
                ->orderByDesc('fecha_inicio')
                ->first();

            return [$periodo, null];
        }

        $subperiodo = DB::table('subperiodos')
            ->join('periodos', 'periodos.id', '=', 'subperiodos.periodo_id')
            ->whereNull('periodos.concluido_at')
            ->whereNull('subperiodos.concluido_at')
            ->where('subperiodos.insc_inicio', '<=', $hoy)
            ->where('subperiodos.insc_fin', '>=', $hoy)
            ->orderByDesc('periodos.fecha_inicio')
            ->orderByDesc('subperiodos.numero')
            ->first(['subperiodos.id', 'subperiodos.numero', 'subperiodos.periodo_id', 'periodos.nombre']);

        if (! $subperiodo) {
            return [null, null];
        }

        return [(object) ['id' => $subperiodo->periodo_id, 'nombre' => $subperiodo->nombre], $subperiodo];
    }

    // Curso del alumno que todavía no tiene resultado (aceptado o pendiente de validar)
    private function inscripcionSinResultado(int $alumnoId)
    {
        return DB::table('inscripciones')
            ->join('periodos', 'periodos.id', '=', 'inscripciones.periodo_id')
            ->leftJoin('subperiodos', 'subperiodos.id', '=', 'inscripciones.subperiodo_id')
            ->where('inscripciones.alumno_id', $alumnoId)
            ->where('inscripciones.estado', '<>', 'rechazada')
            ->where('inscripciones.resultado', 'pendiente')
            ->orderByDesc('inscripciones.id')
            ->first(['periodos.nombre as periodo', 'subperiodos.numero as subperiodo']);
    }

    private function mensajeSinResultado($inscripcion): string
    {
        $curso = $inscripcion->subperiodo
            ? "{$inscripcion->periodo} · Externos {$inscripcion->subperiodo}"
            : $inscripcion->periodo;

        return "Tu inscripción de {$curso} todavía no tiene resultado. Podrás inscribirte cuando tu docente lo registre.";
    }

    private function mensajes(): array
    {
        return [
            'required'        => 'Por favor, especifique :attribute.',
            'string'          => 'El campo :attribute debe ser texto válido.',
            'integer'         => 'El campo :attribute debe ser un número entero.',
            'between'         => 'El campo :attribute debe estar entre :min y :max.',
            'exists'          => 'El valor seleccionado en :attribute no es válido.',
            'image'           => 'El campo :attribute debe ser una imagen.',
            'mimes'           => 'El campo :attribute debe ser de tipo: :values.',
            'regex'           => 'El campo :attribute debe tener solo números (mínimo 10).',
            'max'             => 'El campo :attribute no debe superar :max.',
            'comprobante.max' => 'El comprobante no debe superar los 4 MB (4096 KB).',
        ];
    }

    private function atributos(): array
    {
        return [
            'nombre'          => 'el nombre completo',
            'celular'         => 'el celular',
            'nivel_id'        => 'el nivel',
            'hora_inicio'     => 'el horario',
            'numero_control'  => 'el número de control',
            'semestre'        => 'el semestre',
            'carrera_id'      => 'la carrera',
            'referencia_pago' => 'la referencia de pago',
            'comprobante'     => 'el comprobante de pago',
        ];
    }

    // Corta el proceso con un mensaje que el formulario puede mostrar
    private function fallo(string $mensaje): never
    {
        throw new HttpResponseException(response()->json(['message' => $mensaje], 422));
    }
}