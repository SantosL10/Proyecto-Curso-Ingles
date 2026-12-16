<?php

namespace App\Http\Controllers;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Pantalla del docente: sus grupos y el resultado de sus alumnos
class DocenteController extends Controller
{
    // Solo los grupos del docente que inició sesión
    public function grupos(Request $request)
    {
        $grupos = DB::table('grupos')
            ->join('niveles', 'niveles.id', '=', 'grupos.nivel_id')
            ->join('periodos', 'periodos.id', '=', 'grupos.periodo_id')
            ->leftJoin('subperiodos', 'subperiodos.id', '=', 'grupos.subperiodo_id')
            ->where('grupos.docente_id', $request->user()->id)
            ->select(
                'grupos.id',
                'periodos.nombre as periodo',
                'periodos.concluido_at as periodo_concluido_at',
                'subperiodos.numero as subperiodo_numero',
                'subperiodos.concluido_at as subperiodo_concluido_at',
                'niveles.clave',
                'niveles.nombre as nivel',
                'grupos.salon',
                'grupos.hora_inicio',
                'grupos.hora_fin',
                'grupos.cupo',
                'grupos.activo'
            )
            ->selectSub(function ($q) {
                $q->from('inscripciones')
                  ->selectRaw('count(*)')
                  ->whereColumn('inscripciones.grupo_id', 'grupos.id')
                  ->where('inscripciones.estado', 'aceptada');
            }, 'aceptados')
            ->selectSub(function ($q) {
                $q->from('inscripciones')
                  ->selectRaw('count(*)')
                  ->whereColumn('inscripciones.grupo_id', 'grupos.id')
                  ->where('inscripciones.estado', 'aceptada')
                  ->where('inscripciones.resultado', '<>', 'pendiente');
            }, 'con_resultado')
            ->orderByDesc('periodos.fecha_inicio')
            ->orderBy('subperiodos.numero')
            ->orderBy('niveles.orden')
            ->orderBy('grupos.hora_inicio')
            ->get()
            ->map(function ($g) {
                // Concluido si su periodo o su subperiodo ya se concluyó
                $g->concluido = (bool) ($g->periodo_concluido_at || $g->subperiodo_concluido_at);

                return $g;
            });

        return response()->json($grupos);
    }

    // Alumnos aceptados de un grupo del docente (los pendientes de pago y los rechazados no salen)
    public function alumnos(Request $request, int $grupo)
    {
        $propio = DB::table('grupos')
            ->where('id', $grupo)
            ->where('docente_id', $request->user()->id)
            ->exists();

        if (! $propio) {
            $this->fallo('Ese grupo no es tuyo o no existe.', 404);
        }

        $alumnos = DB::table('inscripciones')
            ->join('alumnos', 'alumnos.id', '=', 'inscripciones.alumno_id')
            ->leftJoin('alumnos_internos', 'alumnos_internos.alumno_id', '=', 'alumnos.id')
            ->where('inscripciones.grupo_id', $grupo)
            ->where('inscripciones.estado', 'aceptada')
            ->orderBy('alumnos.nombre')
            ->get([
                'inscripciones.id',
                'alumnos.nombre',
                'alumnos.correo',
                'alumnos_internos.numero_control',
                'inscripciones.resultado',
            ]);

        return response()->json($alumnos);
    }

    // Marca si un alumno acreditó o no. Al acreditar, su nivel queda registrado y avanza
    public function resultado(Request $request, int $id)
    {
        $datos = $request->validate(
            ['resultado' => ['required', 'in:pendiente,acreditado,no_acreditado']],
            [
                'resultado.required' => 'Por favor, seleccione un resultado.',
                'resultado.in'       => 'El resultado seleccionado no es válido.',
            ]
        );

        return DB::transaction(function () use ($request, $id, $datos) {
            // La inscripción debe ser de un grupo de este docente
            $insc = DB::table('inscripciones')
                ->join('grupos', 'grupos.id', '=', 'inscripciones.grupo_id')
                ->where('inscripciones.id', $id)
                ->where('grupos.docente_id', $request->user()->id)
                ->lockForUpdate()
                ->first([
                    'inscripciones.id',
                    'inscripciones.alumno_id',
                    'inscripciones.estado',
                    'inscripciones.resultado',
                    'inscripciones.periodo_id',
                    'inscripciones.subperiodo_id',
                    'grupos.nivel_id',
                ]);

            if (! $insc) {
                $this->fallo('No encontramos esa inscripción en tus grupos.', 404);
            }

            if ($insc->estado !== 'aceptada') {
                $this->fallo('Solo se marca resultado a los alumnos aceptados.');
            }

            if ($this->noIniciado($insc->periodo_id, $insc->subperiodo_id)) {
                $this->fallo('Este curso todavía no inicia. Aún no se pueden marcar resultados.');
            }

            if ($motivo = $this->concluido($insc->periodo_id, $insc->subperiodo_id)) {
                $this->fallo($motivo . ' Ya no se pueden cambiar los resultados.');
            }

            if ($insc->resultado === $datos['resultado']) {
                return response()->json(['message' => 'Resultado guardado correctamente.']);
            }

            // Para corregir un resultado ya marcado, el alumno no debe haberse inscrito después a otro curso
            if ($insc->resultado !== 'pendiente') {
                $despues = DB::table('inscripciones')
                    ->where('alumno_id', $insc->alumno_id)
                    ->where('id', '>', $insc->id)
                    ->where('estado', '<>', 'rechazada')
                    ->exists();

                if ($despues) {
                    $this->fallo('El alumno ya se inscribió a otro curso después de este. No se puede cambiar este resultado.');
                }
            }

            DB::table('inscripciones')->where('id', $insc->id)->update(['resultado' => $datos['resultado']]);

            // Acreditado: se registra su nivel. Si se corrige, se quita el que registró el curso
            if ($datos['resultado'] === 'acreditado') {
                DB::table('acreditaciones')->insertOrIgnore([
                    'alumno_id' => $insc->alumno_id,
                    'nivel_id'  => $insc->nivel_id,
                    'origen'    => 'curso',
                ]);
            } elseif ($insc->resultado === 'acreditado') {
                DB::table('acreditaciones')
                    ->where('alumno_id', $insc->alumno_id)
                    ->where('nivel_id', $insc->nivel_id)
                    ->where('origen', 'curso')
                    ->delete();
            }

            return response()->json(['message' => 'Resultado guardado correctamente.']);
        });
    }

    // true si el curso todavía no empieza (externos: subperiodo, internos: periodo)
    private function noIniciado(int $periodoId, ?int $subperiodoId): bool
    {
        $inicio = $subperiodoId
            ? DB::table('subperiodos')->where('id', $subperiodoId)->value('fecha_inicio')
            : DB::table('periodos')->where('id', $periodoId)->value('fecha_inicio');

        // Hora de Baja California Sur, para que no se abra un día antes
        return $inicio && now('America/Mazatlan')->toDateString() < substr($inicio, 0, 10);
    }

    // Texto si el periodo o el subperiodo ya está concluido; null si sigue abierto
    private function concluido(int $periodoId, ?int $subperiodoId): ?string
    {
        $periodo = DB::table('periodos')->where('id', $periodoId)->first();

        if ($periodo && $periodo->concluido_at) {
            return "El periodo {$periodo->nombre} ya está concluido.";
        }

        if ($subperiodoId) {
            $sub = DB::table('subperiodos')->where('id', $subperiodoId)->first();

            if ($sub && $sub->concluido_at) {
                return "Externos {$sub->numero} ya está concluido.";
            }
        }

        return null;
    }

    // Corta el proceso con un mensaje que la pantalla puede mostrar
    private function fallo(string $mensaje, int $codigo = 422): never
    {
        throw new HttpResponseException(response()->json(['message' => $mensaje], $codigo));
    }
}