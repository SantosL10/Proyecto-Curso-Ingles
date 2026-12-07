<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Exceptions\HttpResponseException;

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
            ->join('periodos', 'periodos.id', '=', 'inscripciones.periodo_id')
            ->leftJoin('subperiodos', 'subperiodos.id', '=', 'inscripciones.subperiodo_id')
            ->leftJoin('alumnos_internos', 'alumnos_internos.alumno_id', '=', 'alumnos.id')
            ->leftJoin('carreras', 'carreras.id', '=', 'alumnos_internos.carrera_id')
            ->leftJoin('pagos', 'pagos.inscripcion_id', '=', 'inscripciones.id')
            ->select(
                'inscripciones.id',
                'inscripciones.estado',
                'inscripciones.grupo_id',
                'inscripciones.created_at as fecha',
                'periodos.nombre as periodo',
                'subperiodos.numero as subperiodo_numero',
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
                'pagos.referencia',
                'pagos.motivo_rechazo',
                'alumnos.correo',
                'pagos.id as pago_id',
            )
            ->orderByDesc('inscripciones.created_at')
            ->get();

        return response()->json($inscripciones);
    }

    // Acepta una solicitud en el grupo que ya tiene asignado
    public function aceptar(int $id)
    {
        return DB::transaction(function () use ($id) {
            $inscripcion = DB::table('inscripciones')->where('id', $id)->lockForUpdate()->first();

            if (! $inscripcion) {
                $this->fallo('La inscripción no existe.', 404);
            }

            if ($inscripcion->estado !== 'pendiente') {
                $this->fallo('Esta inscripción ya fue atendida.');
            }

            $grupo = DB::table('grupos')->where('id', $inscripcion->grupo_id)->lockForUpdate()->first();

            if (! $grupo) {
                $this->fallo('El grupo asignado no existe.', 404);
            }

            $ocupados = DB::table('inscripciones')
                ->where('grupo_id', $grupo->id)
                ->where('id', '<>', $id)
                ->where('estado', '<>', 'rechazada')
                ->count();

            if ($ocupados >= (int) $grupo->cupo) {
                $this->fallo('El grupo ya alcanzó su cupo máximo.');
            }

            DB::table('inscripciones')->where('id', $id)->update(['estado' => 'aceptada']);

            return response()->json(['message' => 'Inscripción aceptada correctamente.']);
        });
    }

    // Rechaza una solicitud de externo y guarda el motivo en su pago
    public function rechazar(Request $request, int $id)
    {
        $datos = $request->validate(
            ['motivo' => ['required', 'string', 'max:255']],
            [
                'motivo.required' => 'Por favor, especifique el motivo del rechazo.',
                'motivo.string'   => 'El motivo del rechazo debe ser texto válido.',
                'motivo.max'      => 'El motivo del rechazo no debe superar :max caracteres.',
            ]
        );

        return DB::transaction(function () use ($id, $datos) {
            $inscripcion = DB::table('inscripciones')->where('id', $id)->lockForUpdate()->first();

            if (! $inscripcion) {
                $this->fallo('La inscripción no existe.', 404);
            }

            if ($inscripcion->estado !== 'pendiente') {
                $this->fallo('Esta inscripción ya fue atendida.');
            }

            $pago = DB::table('pagos')->where('inscripcion_id', $id)->first();

            if (! $pago) {
                $this->fallo('Solo se pueden rechazar solicitudes con pago (externos).');
            }

            DB::table('pagos')->where('id', $pago->id)->update(['motivo_rechazo' => $datos['motivo']]);
            DB::table('inscripciones')->where('id', $id)->update(['estado' => 'rechazada']);

            return response()->json(['message' => 'Inscripción rechazada correctamente.']);
        });
    }

    // Muestra la imagen del comprobante de una inscripción
    public function comprobante(int $id)
    {
        $pago = DB::table('pagos')->where('inscripcion_id', $id)->first();

        if (! $pago || ! Storage::exists($pago->comprobante_ruta)) {
            abort(404);
        }

        return Storage::response($pago->comprobante_ruta, null, ['Cache-Control' => 'private, no-store']);
    }

    // Corta el proceso con un mensaje que la pantalla puede mostrar
    private function fallo(string $mensaje, int $codigo = 422): never
    {
        throw new HttpResponseException(response()->json(['message' => $mensaje], $codigo));
    }
}