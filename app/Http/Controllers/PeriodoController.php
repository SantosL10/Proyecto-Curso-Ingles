<?php

namespace App\Http\Controllers;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Controlador de periodos (internos) y de sus dos subperiodos de externos
class PeriodoController extends Controller
{
    // Periodos con sus subperiodos, el más nuevo primero
    public function index()
    {
        $hoy = now()->toDateString();

        $subperiodos = DB::table('subperiodos')->orderBy('numero')->get()->groupBy('periodo_id');

        $periodos = DB::table('periodos')->orderByDesc('fecha_inicio')->get()->map(function ($p) use ($hoy, $subperiodos) {
            $hijos = $subperiodos->get($p->id, collect())
                ->map(fn ($s) => $this->datosSubperiodo($s, $p, $hoy))
                ->values();

            $estado = $this->estado($p->fecha_inicio, $p->concluido_at, $hoy);
            $internos = $this->estadoInscripcion($p->insc_internos_inicio, $p->insc_internos_fin, $hoy);

            // Configurada solo si están las fechas de internos y las de los dos subperiodos
            $configurada = $internos !== 'sin_configurar'
                && $hijos->count() === 2
                && $hijos->every(fn ($s) => $s['inscripcion'] !== 'sin_configurar');

            return [
                'id'                      => $p->id,
                'nombre'                  => $p->nombre,
                'fecha_inicio'            => $this->fecha($p->fecha_inicio),
                'fecha_fin'               => $this->fecha($p->fecha_fin),
                'insc_internos_inicio'    => $this->fecha($p->insc_internos_inicio),
                'insc_internos_fin'       => $this->fecha($p->insc_internos_fin),
                'concluido_at'            => $p->concluido_at,
                'estado'                  => $estado,
                'por_concluir'            => $estado === 'actual' && $hoy > $this->fecha($p->fecha_fin),
                'inscripcion_configurada' => $configurada,
                'insc_internos'           => $internos,
                'insc_internos_abierta'   => $internos === 'abierta',
                'subperiodos'             => $hijos,
            ];
        });

        return response()->json($periodos);
    }

    // Crea el periodo y sus dos subperiodos de externos
    public function store(Request $request)
    {
        $datos = $request->validate($this->reglas(), $this->mensajesPeriodo(), $this->atributosPeriodo());

        return DB::transaction(function () use ($datos) {
            $this->exigirSinPeriodoAbierto();
            $this->exigirSinCruce($datos);

            $id = DB::table('periodos')->insertGetId([
                'nombre'       => $datos['nombre'],
                'fecha_inicio' => $datos['fecha_inicio'],
                'fecha_fin'    => $datos['fecha_fin'],
            ]);

            foreach ([1, 2] as $n) {
                DB::table('subperiodos')->insert([
                    'periodo_id'   => $id,
                    'numero'       => $n,
                    'fecha_inicio' => $datos["externos{$n}_inicio"],
                    'fecha_fin'    => $datos["externos{$n}_fin"],
                ]);
            }

            return response()->json([
                'id'      => $id,
                'nombre'  => $datos['nombre'],
                'message' => 'Periodo registrado correctamente.',
            ], 201);
        });
    }

    // Edita el periodo y las fechas de sus subperiodos
    public function update(Request $request, int $periodo)
    {
        $datos = $request->validate($this->reglas($periodo), $this->mensajesPeriodo(), $this->atributosPeriodo());

        return DB::transaction(function () use ($periodo, $datos) {
            $actual = DB::table('periodos')->where('id', $periodo)->lockForUpdate()->first();

            if (! $actual) {
                $this->fallo('El periodo no existe.', 404);
            }

            if ($actual->concluido_at) {
                $this->fallo('El periodo está concluido. Reábrelo para editarlo.');
            }

            $this->exigirSinCruce($datos, $periodo);

            DB::table('periodos')->where('id', $periodo)->update([
                'nombre'       => $datos['nombre'],
                'fecha_inicio' => $datos['fecha_inicio'],
                'fecha_fin'    => $datos['fecha_fin'],
            ]);

            foreach ([1, 2] as $n) {
                $sub = DB::table('subperiodos')
                    ->where('periodo_id', $periodo)
                    ->where('numero', $n)
                    ->lockForUpdate()
                    ->first();

                if (! $sub) {
                    continue;
                }

                $cambia = $this->fecha($sub->fecha_inicio) !== $datos["externos{$n}_inicio"]
                    || $this->fecha($sub->fecha_fin) !== $datos["externos{$n}_fin"];

                if ($sub->concluido_at && $cambia) {
                    $this->fallo("Externos {$n} ya está concluido. Reábrelo para cambiar sus fechas.");
                }

                DB::table('subperiodos')->where('id', $sub->id)->update([
                    'fecha_inicio' => $datos["externos{$n}_inicio"],
                    'fecha_fin'    => $datos["externos{$n}_fin"],
                ]);
            }

            return response()->json(['message' => 'Periodo actualizado correctamente.']);
        });
    }

    // Guarda las fechas de inscripción: internos en el periodo y externos en cada subperiodo
    public function inscripcion(Request $request, int $periodo)
    {
        $p = DB::table('periodos')->where('id', $periodo)->first();

        if (! $p) {
            $this->fallo('El periodo no existe.', 404);
        }

        if ($p->concluido_at) {
            $this->fallo('El periodo está concluido. Reábrelo para cambiar sus fechas.');
        }

        $subs = DB::table('subperiodos')->where('periodo_id', $periodo)->get()->keyBy('numero');
        $s1 = $subs->get(1);
        $s2 = $subs->get(2);

        if (! $s1 || ! $s2) {
            $this->fallo('El periodo no tiene sus dos subperiodos de externos.');
        }

        // La inscripción puede abrirse antes de las clases y hasta el fin de clases
        $dmy = fn ($f) => date('d/m/Y', strtotime($this->fecha($f)));

        $datos = $request->validate([
            'insc_internos_inicio'  => ['required', 'date'],
            'insc_internos_fin'     => ['required', 'date', 'after_or_equal:insc_internos_inicio', 'before_or_equal:' . $this->fecha($p->fecha_fin)],
            'externos1_insc_inicio' => ['required', 'date'],
            'externos1_insc_fin'    => ['required', 'date', 'after_or_equal:externos1_insc_inicio', 'before_or_equal:' . $this->fecha($s1->fecha_fin)],
            'externos2_insc_inicio' => ['required', 'date', 'after:externos1_insc_fin'],
            'externos2_insc_fin'    => ['required', 'date', 'after_or_equal:externos2_insc_inicio', 'before_or_equal:' . $this->fecha($s2->fecha_fin)],
        ], array_merge($this->mensajesPeriodo(), [
            'insc_internos_fin.before_or_equal'  => 'La inscripción de internos no puede terminar después del fin de clases (' . $dmy($p->fecha_fin) . ').',
            'externos1_insc_fin.before_or_equal' => 'La inscripción de Externos 1 no puede terminar después de su fin de clases (' . $dmy($s1->fecha_fin) . ').',
            'externos2_insc_fin.before_or_equal' => 'La inscripción de Externos 2 no puede terminar después de su fin de clases (' . $dmy($s2->fecha_fin) . ').',
            'externos2_insc_inicio.after'        => 'La inscripción de Externos 2 debe empezar después de que termine la de Externos 1.',
        ]), $this->atributosPeriodo());

        DB::transaction(function () use ($periodo, $s1, $s2, $datos) {
            DB::table('periodos')->where('id', $periodo)->update([
                'insc_internos_inicio' => $datos['insc_internos_inicio'],
                'insc_internos_fin'    => $datos['insc_internos_fin'],
            ]);

            foreach ([1 => $s1, 2 => $s2] as $n => $sub) {
                DB::table('subperiodos')->where('id', $sub->id)->update([
                    'insc_inicio' => $datos["externos{$n}_insc_inicio"],
                    'insc_fin'    => $datos["externos{$n}_insc_fin"],
                ]);
            }
        });

        return response()->json(['message' => 'Fechas guardadas.']);
    }

    // Concluye el periodo y sus subperiodos; exige que todos los alumnos tengan resultado
    public function concluir(int $periodo)
    {
        return DB::transaction(function () use ($periodo) {
            $p = DB::table('periodos')->where('id', $periodo)->lockForUpdate()->first();

            if (! $p) {
                $this->fallo('El periodo no existe.', 404);
            }

            if ($p->concluido_at) {
                $this->fallo('Este periodo ya está concluido.');
            }

            $this->exigirResultados(DB::table('inscripciones')->where('periodo_id', $periodo));

            DB::table('subperiodos')->where('periodo_id', $periodo)->whereNull('concluido_at')->update(['concluido_at' => now()]);
            DB::table('periodos')->where('id', $periodo)->update(['concluido_at' => now()]);

            return response()->json(['message' => 'Periodo concluido correctamente.']);
        });
    }

    // Vuelve a abrir un periodo concluido (sus subperiodos se reabren por separado)
    public function reabrir(int $periodo)
    {
        $p = DB::table('periodos')->where('id', $periodo)->first();

        if (! $p) {
            $this->fallo('El periodo no existe.', 404);
        }

        if (! $p->concluido_at) {
            $this->fallo('Este periodo no está concluido.');
        }

        $this->exigirSinPeriodoAbierto();

        DB::table('periodos')->where('id', $periodo)->update(['concluido_at' => null]);

        return response()->json(['message' => 'Periodo reabierto correctamente.']);
    }

    // Concluye un subperiodo de externos; exige que todos sus alumnos tengan resultado
    public function concluirSubperiodo(int $id)
    {
        return DB::transaction(function () use ($id) {
            $s = DB::table('subperiodos')->where('id', $id)->lockForUpdate()->first();

            if (! $s) {
                $this->fallo('El subperiodo no existe.', 404);
            }

            if ($s->concluido_at) {
                $this->fallo('Este subperiodo ya está concluido.');
            }

            $this->exigirResultados(DB::table('inscripciones')->where('subperiodo_id', $id));

            DB::table('subperiodos')->where('id', $id)->update(['concluido_at' => now()]);

            return response()->json(['message' => 'Subperiodo concluido correctamente.']);
        });
    }

    // Vuelve a abrir un subperiodo; el periodo no debe estar concluido
    public function reabrirSubperiodo(int $id)
    {
        $s = DB::table('subperiodos')->where('id', $id)->first();

        if (! $s) {
            $this->fallo('El subperiodo no existe.', 404);
        }

        if (! $s->concluido_at) {
            $this->fallo('Este subperiodo no está concluido.');
        }

        $periodo = DB::table('periodos')->where('id', $s->periodo_id)->first();

        if ($periodo && $periodo->concluido_at) {
            $this->fallo('El periodo está concluido. Reábrelo primero.');
        }

        DB::table('subperiodos')->where('id', $id)->update(['concluido_at' => null]);

        return response()->json(['message' => 'Subperiodo reabierto correctamente.']);
    }

    // ---------- Apoyos ----------

    // Solo puede haber un periodo sin concluir
    private function exigirSinPeriodoAbierto(): void
    {
        $abierto = DB::table('periodos')->whereNull('concluido_at')->first();

        if ($abierto) {
            $this->fallo("Primero debes concluir el periodo {$abierto->nombre}.");
        }
    }

    // No permite que las fechas de dos periodos se encimen
    private function exigirSinCruce(array $datos, ?int $ignorar = null): void
    {
        $otro = DB::table('periodos')
            ->when($ignorar, fn ($q) => $q->where('id', '<>', $ignorar))
            ->where('fecha_inicio', '<=', $datos['fecha_fin'])
            ->where('fecha_fin', '>=', $datos['fecha_inicio'])
            ->first();

        if ($otro) {
            $this->fallo("Las fechas se cruzan con el periodo {$otro->nombre}.");
        }
    }

    // Falla si quedan solicitudes sin atender o alumnos aceptados sin resultado
    private function exigirResultados(Builder $inscripciones): void
    {
        $porAtender = (clone $inscripciones)->where('estado', 'pendiente')->count();
        $sinResultado = (clone $inscripciones)->where('estado', 'aceptada')->where('resultado', 'pendiente')->count();

        if (! $porAtender && ! $sinResultado) {
            return;
        }

        $partes = [];

        if ($porAtender) {
            $partes[] = "{$porAtender} solicitud(es) por aceptar o rechazar";
        }

        if ($sinResultado) {
            $partes[] = "{$sinResultado} alumno(s) sin resultado (acreditado o no acreditado)";
        }

        $this->fallo('No se puede concluir: faltan ' . implode(' y ', $partes) . '.');
    }

    private function datosSubperiodo($s, $p, string $hoy): array
    {
        $estado = $this->estado($s->fecha_inicio, $s->concluido_at, $hoy);
        $inscripcion = $this->estadoInscripcion($s->insc_inicio, $s->insc_fin, $hoy);

        return [
            'id'           => $s->id,
            'numero'       => $s->numero,
            'nombre'       => "{$p->nombre} · Externos {$s->numero}",
            'fecha_inicio' => $this->fecha($s->fecha_inicio),
            'fecha_fin'    => $this->fecha($s->fecha_fin),
            'insc_inicio'  => $this->fecha($s->insc_inicio),
            'insc_fin'     => $this->fecha($s->insc_fin),
            'concluido_at' => $s->concluido_at,
            'estado'       => $estado,
            'por_concluir' => $estado === 'actual' && $hoy > $this->fecha($s->fecha_fin),
            'inscripcion'  => $inscripcion,
            'insc_abierta' => $inscripcion === 'abierta',
        ];
    }

    // Deja la fecha como AAAA-MM-DD
    private function fecha($valor): ?string
    {
        return $valor ? substr((string) $valor, 0, 10) : null;
    }

    // Próximo, actual o concluido. Solo concluye con el botón, no por pasar la fecha
    private function estado($inicio, $concluido, string $hoy): string
    {
        if ($concluido) {
            return 'concluido';
        }

        if ($hoy < $this->fecha($inicio)) {
            return 'proximo';
        }

        return 'actual';
    }

    // Sin configurar, programada, abierta o cerrada
    private function estadoInscripcion($inicio, $fin, string $hoy): string
    {
        $inicio = $this->fecha($inicio);
        $fin = $this->fecha($fin);

        if (! $inicio || ! $fin) {
            return 'sin_configurar';
        }

        if ($hoy < $inicio) {
            return 'programada';
        }

        if ($hoy > $fin) {
            return 'cerrada';
        }

        return 'abierta';
    }

    private function reglas(?int $ignorar = null): array
    {
        return [
            'nombre'           => ['required', 'string', 'max:50', 'regex:/^S-[12]-\d{4}$/', Rule::unique('periodos', 'nombre')->ignore($ignorar)],
            'fecha_inicio'     => ['required', 'date'],
            'fecha_fin'        => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'externos1_inicio' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'externos1_fin'    => ['required', 'date', 'after_or_equal:externos1_inicio'],
            'externos2_inicio' => ['required', 'date', 'after:externos1_fin'],
            'externos2_fin'    => ['required', 'date', 'after_or_equal:externos2_inicio', 'before_or_equal:fecha_fin'],
        ];
    }

    private function mensajesPeriodo(): array
    {
        return [
            'required'        => 'Por favor, especifique :attribute.',
            'date'            => 'El campo :attribute debe ser una fecha válida.',
            'max'             => 'El campo :attribute no debe superar :max caracteres.',
            'unique'          => 'Ya existe un periodo con :attribute.',
            'nombre.regex'    => 'El nombre debe tener el formato S-1-2027 o S-2-2027.',
            'after'           => 'El campo :attribute debe ser posterior a :date.',
            'after_or_equal'  => 'El campo :attribute debe ser igual o posterior a :date.',
            'before_or_equal' => 'El campo :attribute no puede ser posterior a :date.',
        ];
    }

    private function atributosPeriodo(): array
    {
        return [
            'nombre'                => 'el nombre del periodo',
            'fecha_inicio'          => 'la fecha de inicio de clases',
            'fecha_fin'             => 'la fecha de fin de clases',
            'externos1_inicio'      => 'el inicio de Externos 1',
            'externos1_fin'         => 'el fin de Externos 1',
            'externos2_inicio'      => 'el inicio de Externos 2',
            'externos2_fin'         => 'el fin de Externos 2',
            'insc_internos_inicio'  => 'el inicio de inscripción de internos',
            'insc_internos_fin'     => 'el fin de inscripción de internos',
            'externos1_insc_inicio' => 'el inicio de inscripción de Externos 1',
            'externos1_insc_fin'    => 'el fin de inscripción de Externos 1',
            'externos2_insc_inicio' => 'el inicio de inscripción de Externos 2',
            'externos2_insc_fin'    => 'el fin de inscripción de Externos 2',
        ];
    }

    // Corta el proceso con un mensaje que la pantalla puede mostrar
    private function fallo(string $mensaje, int $codigo = 422): never
    {
        throw new HttpResponseException(response()->json(['message' => $mensaje], $codigo));
    }
}