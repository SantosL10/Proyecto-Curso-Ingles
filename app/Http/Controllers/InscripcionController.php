<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

// Solicitudes de inscripción que ve el administrador
class InscripcionController extends Controller
{
    // Todas las inscripciones, las más nuevas primero
    public function index()
    {
        $inscripciones = DB::table('inscripciones')
            ->join('alumnos', 'alumnos.id', '=', 'inscripciones.alumno_id')
            ->join('grupos', 'grupos.id', '=', 'inscripciones.grupo_id')
            ->join('niveles', 'niveles.id', '=', 'grupos.nivel_id')
            ->leftJoin('alumnos_internos', 'alumnos_internos.alumno_id', '=', 'alumnos.id')
            ->leftJoin('carreras', 'carreras.id', '=', 'alumnos_internos.carrera_id')
            ->leftJoin('pagos', 'pagos.inscripcion_id', '=', 'inscripciones.id')
            ->select(
                'inscripciones.id',
                'inscripciones.estado',
                'inscripciones.grupo_id',
                'inscripciones.created_at as fecha',
                'alumnos.nombre',
                'niveles.tipo',
                'niveles.clave',
                'niveles.nombre as nivel',
                'grupos.salon',
                'grupos.hora_inicio',
                'grupos.hora_fin',
                'alumnos_internos.numero_control',
                'alumnos_internos.semestre',
                'carreras.nombre as carrera',
                'pagos.referencia'
            )
            ->orderByDesc('inscripciones.created_at')
            ->get();

        return response()->json($inscripciones);
    }
    // Grupos a los que se puede pasar una solicitud: mismo periodo y nivel, con cupo
    public function grupos(int $id)
    {
        $inscripcion = DB::table('inscripciones')->where('id', $id)->first();

        if (! $inscripcion) {
            return response()->json(['message' => 'La inscripción no existe.'], 404);
        }

        $actual = DB::table('grupos')->where('id', $inscripcion->grupo_id)->first();

        $grupos = DB::table('grupos')
            ->where('periodo_id', $inscripcion->periodo_id)
            ->where('nivel_id', $actual->nivel_id)
            ->select('id', 'salon', 'hora_inicio', 'hora_fin', 'cupo')
            ->selectSub(function ($q) {
                $q->from('inscripciones')
                  ->selectRaw('count(*)')
                  ->whereColumn('inscripciones.grupo_id', 'grupos.id')
                  ->where('inscripciones.estado', '<>', 'rechazada');
            }, 'registrados')
            ->orderBy('hora_inicio')
            ->orderBy('salon')
            ->get()
            ->filter(fn ($g) => (int) $g->id === (int) $inscripcion->grupo_id || $g->registrados < $g->cupo)
            ->values();

        return response()->json($grupos);
    }

    // Acepta una solicitud en el grupo que elija el admin
    public function aceptar(Request $request, int $id)
    {
        $datos = $request->validate([
            'grupo_id' => ['required', 'integer', 'exists:grupos,id'],
        ], $this->mensajes(), $this->atributos());

        return DB::transaction(function () use ($datos, $id) {
            $inscripcion = DB::table('inscripciones')->where('id', $id)->lockForUpdate()->first();

            if (! $inscripcion) {
                $this->fallo('La inscripción no existe.', 404);
            }

            if ($inscripcion->estado !== 'pendiente') {
                $this->fallo('Esta inscripción ya fue atendida.');
            }

            $actual = DB::table('grupos')->where('id', $inscripcion->grupo_id)->first();
            $nuevo = DB::table('grupos')->where('id', $datos['grupo_id'])->lockForUpdate()->first();

            // El grupo debe ser del mismo periodo y nivel que pidió el alumno
            if ((int) $nuevo->periodo_id !== (int) $actual->periodo_id || (int) $nuevo->nivel_id !== (int) $actual->nivel_id) {
                $this->fallo('El grupo debe ser del mismo periodo y nivel que pidió el alumno.');
            }

            // Si lo cambia de grupo, que el nuevo todavía tenga lugar
            if ((int) $nuevo->id !== (int) $actual->id) {
                $registrados = DB::table('inscripciones')
                    ->where('grupo_id', $nuevo->id)
                    ->where('estado', '<>', 'rechazada')
                    ->count();

                if ($registrados >= $nuevo->cupo) {
                    $this->fallo('Ese grupo ya no tiene cupo.');
                }
            }

            DB::table('inscripciones')->where('id', $id)->update([
                'grupo_id' => $nuevo->id,
                'estado'   => 'aceptada',
            ]);

            return response()->json(['message' => 'Inscripción aceptada.']);
        });
    }

    // Corta el proceso con un mensaje que la pantalla puede mostrar
    private function fallo(string $mensaje, int $codigo = 422): never
    {
        throw new HttpResponseException(response()->json(['message' => $mensaje], $codigo));
    }

}