<?php

namespace App\Http\Controllers;

use App\Models\Grupo;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Controlador de grupos (cada grupo es un nivel con su horario, salón, cupo y docente)
class GrupoController extends Controller
{
    // Todos los grupos, con su docente y cuántos alumnos llevan
    public function index()
    {
        $grupos = DB::table('grupos')
            ->join('niveles', 'niveles.id', '=', 'grupos.nivel_id')
            ->join('periodos', 'periodos.id', '=', 'grupos.periodo_id')
            ->leftJoin('users', 'users.id', '=', 'grupos.docente_id')
            ->select(
                'grupos.id',
                'grupos.periodo_id',
                'periodos.nombre as periodo',
                'grupos.nivel_id',
                'niveles.clave',
                'niveles.nombre as nivel',
                'niveles.tipo',
                'grupos.docente_id',
                'users.name as docente',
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
                  ->where('inscripciones.estado', '<>', 'rechazada');
            }, 'registrados')
            ->orderByDesc('periodos.fecha_inicio')
            ->orderBy('niveles.tipo')
            ->orderBy('niveles.orden')
            ->orderBy('grupos.hora_inicio')
            ->orderBy('grupos.salon')
            ->get();

        return response()->json($grupos);
    }

    // Docentes activos. Si mandan periodo y horas, solo los que están libres a esa hora
    public function docentes(Request $request)
    {
        $docentes = User::where('rol', 'docente')->where('activo', true);

        if ($request->filled(['periodo_id', 'hora_inicio', 'hora_fin'])) {
            $ocupados = DB::table('grupos')
                ->where('periodo_id', $request->periodo_id)
                ->where('activo', true)
                ->whereNotNull('docente_id')
                ->where('hora_inicio', '<', $request->hora_fin)
                ->where('hora_fin', '>', $request->hora_inicio)
                ->when($request->grupo_id, fn ($q) => $q->where('id', '<>', $request->grupo_id))
                ->pluck('docente_id');

            $docentes->whereNotIn('id', $ocupados);
        }

        return response()->json($docentes->orderBy('name')->get(['id', 'name']));
    }

    // Crea un grupo (el docente es opcional y se puede asignar después)
    public function store(Request $request)
    {
        $reglas = $this->reglasGrupo($request) + [
            'periodo_id' => 'required|exists:periodos,id',
            'nivel_id'   => 'required|exists:niveles,id',
            'docente_id' => ['nullable', $this->reglaDocente()],
        ];

        $datos = $request->validate($reglas, $this->mensajes(), $this->atributos());

        if ($respuesta = $this->salonOcupado($datos)) {
            return $respuesta;
        }

        if (! empty($datos['docente_id'])) {
            $respuesta = $this->docenteOcupado(
                (int) $datos['periodo_id'],
                (int) $datos['docente_id'],
                $datos['hora_inicio'],
                $datos['hora_fin']
            );

            if ($respuesta) {
                return $respuesta;
            }
        }

        return response()->json(Grupo::create($datos), 201);
    }

    // Cambia salón, horas y cupo (el periodo y el nivel no se cambian, para no mover alumnos)
    public function datos(Request $request, Grupo $grupo)
    {
        $datos = $request->validate($this->reglasGrupo($request), $this->mensajes(), $this->atributos());

        if ($respuesta = $this->salonOcupado($datos + ['periodo_id' => $grupo->periodo_id], $grupo->id)) {
            return $respuesta;
        }

        if ($grupo->docente_id && $grupo->activo) {
            $respuesta = $this->docenteOcupado(
                $grupo->periodo_id,
                $grupo->docente_id,
                $datos['hora_inicio'],
                $datos['hora_fin'],
                $grupo->id
            );

            if ($respuesta) {
                return $respuesta;
            }
        }

        $registrados = DB::table('inscripciones')
            ->where('grupo_id', $grupo->id)
            ->where('estado', '<>', 'rechazada')
            ->count();

        if ($datos['cupo'] < $registrados) {
            return response()->json([
                'message' => "El cupo no puede ser menor a los {$registrados} alumnos ya registrados.",
            ], 422);
        }

        $grupo->update($datos);

        return response()->json($grupo);
    }

    // Asigna (o quita, mandando null) el docente de un grupo
    public function update(Request $request, Grupo $grupo)
    {
        $datos = $request->validate([
            'docente_id' => ['nullable', $this->reglaDocente()],
        ], $this->mensajes(), $this->atributos());

        if (! empty($datos['docente_id']) && $grupo->activo) {
            $respuesta = $this->docenteOcupado(
                $grupo->periodo_id,
                (int) $datos['docente_id'],
                $grupo->hora_inicio,
                $grupo->hora_fin,
                $grupo->id
            );

            if ($respuesta) {
                return $respuesta;
            }
        }

        $grupo->update($datos);

        return response()->json($grupo);
    }

    // Activa o desactiva un grupo (un grupo inactivo no recibe inscripciones nuevas)
    public function cambiarEstado(Grupo $grupo)
    {
        // Al activarlo, su docente no debe tener otro grupo a la misma hora
        if (! $grupo->activo && $grupo->docente_id) {
            $respuesta = $this->docenteOcupado(
                $grupo->periodo_id,
                $grupo->docente_id,
                $grupo->hora_inicio,
                $grupo->hora_fin,
                $grupo->id
            );

            if ($respuesta) {
                return $respuesta;
            }
        }

        $grupo->activo = ! $grupo->activo;
        $grupo->save();

        return response()->json($grupo);
    }

    // Reglas de salón, horas y cupo (el salón se guarda en mayúsculas y sin espacios)
    private function reglasGrupo(Request $request): array
    {
        $request->merge(['salon' => strtoupper(str_replace(' ', '', (string) $request->salon))]);

        return [
            'salon'       => ['required', 'string', 'max:10', 'regex:/^[A-Z0-9]+$/'],
            'hora_inicio' => 'required|date_format:H:i',
            'hora_fin'    => 'required|date_format:H:i|after:hora_inicio',
            'cupo'        => 'required|integer|min:1|max:65535',
        ];
    }

    // El docente debe existir, ser docente y estar activo
    private function reglaDocente()
    {
        return Rule::exists('users', 'id')->where('rol', 'docente')->where('activo', true);
    }

    // Revisa que el salón no esté ocupado en ese periodo y horario
    private function salonOcupado(array $datos, ?int $ignorar = null)
    {
        $choque = DB::table('grupos')
            ->where('periodo_id', $datos['periodo_id'])
            ->where('salon', $datos['salon'])
            ->where('hora_inicio', '<', $datos['hora_fin'])
            ->where('hora_fin', '>', $datos['hora_inicio'])
            ->when($ignorar, fn ($q) => $q->where('id', '<>', $ignorar))
            ->first();

        if ($choque) {
            $de = substr($choque->hora_inicio, 0, 5);
            $a = substr($choque->hora_fin, 0, 5);

            return response()->json([
                'message' => "El salón {$datos['salon']} ya está ocupado de {$de} a {$a} en ese periodo.",
            ], 422);
        }

        return null;
    }

    // Revisa que el docente no tenga otro grupo activo a la misma hora en el periodo
    private function docenteOcupado(int $periodoId, int $docenteId, string $inicio, string $fin, ?int $ignorar = null)
    {
        $choque = DB::table('grupos')
            ->join('niveles', 'niveles.id', '=', 'grupos.nivel_id')
            ->join('users', 'users.id', '=', 'grupos.docente_id')
            ->where('grupos.periodo_id', $periodoId)
            ->where('grupos.docente_id', $docenteId)
            ->where('grupos.activo', true)
            ->where('grupos.hora_inicio', '<', $fin)
            ->where('grupos.hora_fin', '>', $inicio)
            ->when($ignorar, fn ($q) => $q->where('grupos.id', '<>', $ignorar))
            ->select('users.name as docente', 'niveles.clave', 'grupos.hora_inicio', 'grupos.hora_fin')
            ->first();

        if ($choque) {
            $de = date('g:i A', strtotime($choque->hora_inicio));
            $a = date('g:i A', strtotime($choque->hora_fin));

            return response()->json([
                'message' => "{$choque->docente} ya tiene {$choque->clave} de {$de} a {$a}. Elige otro docente o cambia el horario.",
            ], 422);
        }

        return null;
    }
}