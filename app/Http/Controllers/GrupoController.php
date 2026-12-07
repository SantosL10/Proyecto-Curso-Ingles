<?php

namespace App\Http\Controllers;

use App\Models\Grupo;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

// Controlador de grupos (cada grupo es un nivel con su horario, salón, cupo y docente).
// Los grupos de niveles externos pertenecen a un subperiodo; los internos duran todo el periodo.
class GrupoController extends Controller
{
    // Todos los grupos, con su docente y cuántos alumnos llevan
    public function index()
    {
        $grupos = DB::table('grupos')
            ->join('niveles', 'niveles.id', '=', 'grupos.nivel_id')
            ->join('periodos', 'periodos.id', '=', 'grupos.periodo_id')
            ->leftJoin('subperiodos', 'subperiodos.id', '=', 'grupos.subperiodo_id')
            ->leftJoin('users', 'users.id', '=', 'grupos.docente_id')
            ->select(
                'grupos.id',
                'grupos.periodo_id',
                'periodos.nombre as periodo',
                'grupos.subperiodo_id',
                'subperiodos.numero as subperiodo_numero',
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
            ->selectSub(function ($q) {$q->from('inscripciones')
                  ->selectRaw('count(*)')
                  ->whereColumn('inscripciones.grupo_id', 'grupos.id')
                  ->where('inscripciones.estado', '<>', 'rechazada');
            }, 'registrados')
            ->orderByDesc('periodos.fecha_inicio')
            ->orderBy('niveles.tipo')
            ->orderBy('subperiodos.numero')
            ->orderBy('niveles.orden')
            ->orderBy('grupos.hora_inicio')
            ->orderBy('grupos.salon')
            ->get();

        return response()->json($grupos);
    }

    // Docentes activos. Si mandan periodo y horas, solo los que están libres a esa hora
    // (y, si mandan subperiodo, solo se toman en cuenta los grupos de ese subperiodo y los del periodo completo)
    public function docentes(Request $request)
    {
        $docentes = User::where('rol', 'docente')->where('activo', true);

        if ($request->filled(['periodo_id', 'hora_inicio', 'hora_fin'])) {$subperiodo = $request->filled('subperiodo_id') ? (int)$request->subperiodo_id : null;

            $consulta = DB::table('grupos')
                ->where('periodo_id', $request->periodo_id)
                ->where('activo', true)
                ->whereNotNull('docente_id')
                ->where('hora_inicio', '<', $request->hora_fin)
                ->where('hora_fin', '>', $request->hora_inicio)
                ->when($request->grupo_id, fn ($q) => $q->where('id', '<>',$request->grupo_id));

            $ocupados =$this->mismoCalendario($consulta,$subperiodo)->pluck('docente_id');

            $docentes->whereNotIn('id',$ocupados);
        }

        return response()->json($docentes->orderBy('name')->get(['id', 'name']));
    }

    // Crea un grupo (el docente es opcional y se puede asignar después)
    public function store(Request $request)
    {
        $reglas = $this->reglasGrupo($request) + [
            'periodo_id'    => 'required|exists:periodos,id',
            'nivel_id'      => 'required|exists:niveles,id',
            'subperiodo_id' => 'nullable|integer|exists:subperiodos,id',
            'docente_id'    => ['nullable', $this->reglaDocente()],
        ];

        $datos = $request->validate($reglas, $this->mensajesGrupo(),$this->atributosGrupo());

        // Los externos llevan subperiodo; los internos duran todo el periodo
        $nivel = DB::table('niveles')->where('id', $datos['nivel_id'])->first();$subperiodo = null;

        if ($nivel->tipo === 'externo') {
            if (empty($datos['subperiodo_id'])) {
                return response()->json(['message' => 'Elige el subperiodo del grupo (Externos 1 o Externos 2).'], 422);
            }

            $subperiodo = DB::table('subperiodos')
                ->where('id', $datos['subperiodo_id'])
                ->where('periodo_id', $datos['periodo_id'])
                ->first();

            if (! $subperiodo) {
                return response()->json(['message' => 'El subperiodo elegido no pertenece a ese periodo.'], 422);
            }
        }

        $datos['subperiodo_id'] =$subperiodo?->id;

        if ($respuesta =$this->periodoConcluido((int) $datos['periodo_id'],$datos['subperiodo_id'])) {
            return $respuesta;
        }

        if ($respuesta = $this->salonOcupado($datos)) {
            return $respuesta;
        }

        if (! empty($datos['docente_id'])) {
            $respuesta =$this->docenteOcupado(
                (int) $datos['periodo_id'],$datos['subperiodo_id'],
                (int) $datos['docente_id'],
                $datos['hora_inicio'],$datos['hora_fin']
            );

            if ($respuesta) {
                return $respuesta;
            }
        }

        $id = DB::table('grupos')->insertGetId([
            'periodo_id'    => $datos['periodo_id'],
            'subperiodo_id' => $datos['subperiodo_id'],
            'nivel_id'      => $datos['nivel_id'],
            'salon'         => $datos['salon'],
            'docente_id'    => $datos['docente_id'] ?? null,
            'hora_inicio'   => $datos['hora_inicio'],
            'hora_fin'      => $datos['hora_fin'],
            'cupo'          => $datos['cupo'],
        ]);

        return response()->json([
            'id'      => $id,
            'message' => 'Grupo registrado correctamente.',
        ], 201);
    }

    // Cambia salón, horas y cupo (el periodo, el subperiodo y el nivel no se cambian, para no mover alumnos)
    public function datos(Request $request, Grupo$grupo)
    {
        $datos =$request->validate($this->reglasGrupo($request), $this->mensajesGrupo(),$this->atributosGrupo());

        if ($respuesta =$this->periodoConcluido($grupo->periodo_id,$grupo->subperiodo_id)) {
            return $respuesta;
        }

        $propios =$datos + ['periodo_id' => $grupo->periodo_id, 'subperiodo_id' =>$grupo->subperiodo_id];

        if ($respuesta =$this->salonOcupado($propios,$grupo->id)) {
            return $respuesta;
        }

        if ($grupo->docente_id &&$grupo->activo) {
            $respuesta =$this->docenteOcupado(
                $grupo->periodo_id,$grupo->subperiodo_id,
                $grupo->docente_id,$datos['hora_inicio'],
                $datos['hora_fin'],$grupo->id
            );

            if ($respuesta) {
                return $respuesta;
            }
        }

        $registrados = DB::table('inscripciones')
            ->where('grupo_id', $grupo->id)
            ->where('estado', '<>', 'rechazada')
            ->count();

        if ($datos['cupo'] <$registrados) {
            return response()->json([
                'message' => "El cupo no puede ser menor a los {$registrados} alumnos ya registrados.",
            ], 422);
        }

        $grupo->update($datos);

        return response()->json([
            'message' => 'Grupo actualizado correctamente.',
            'grupo'   => $grupo,
        ]);
    }

    // Asigna (o quita, mandando null) el docente de un grupo
    public function update(Request $request, Grupo$grupo)
    {
        $datos =$request->validate([
            'docente_id' => ['nullable', $this->reglaDocente()],
        ], $this->mensajesGrupo(),$this->atributosGrupo());

        if (! empty($datos['docente_id']) &&$grupo->activo) {
            $respuesta =$this->docenteOcupado(
                $grupo->periodo_id,$grupo->subperiodo_id,
                (int) $datos['docente_id'],$grupo->hora_inicio,
                $grupo->hora_fin,$grupo->id
            );

            if ($respuesta) {
                return $respuesta;
            }
        }

        $grupo->update($datos);

        return response()->json([
            'message' => empty($datos['docente_id'])
                ? 'Docente removido del grupo.'
                : 'Docente asignado correctamente.',
            'grupo'   => $grupo,
        ]);
    }

    // Activa o desactiva un grupo (un grupo inactivo no recibe inscripciones nuevas)
    public function cambiarEstado(Grupo $grupo)
    {
        // Al activarlo, su docente no debe tener otro grupo a la misma hora
        if (! $grupo->activo &&$grupo->docente_id) {
            $respuesta =$this->docenteOcupado(
                $grupo->periodo_id,$grupo->subperiodo_id,
                $grupo->docente_id,$grupo->hora_inicio,
                $grupo->hora_fin,$grupo->id
            );

            if ($respuesta) {
                return $respuesta;
            }
        }

        $grupo->activo = !$grupo->activo;
        $grupo->save();

        return response()->json([
            'message' => $grupo->activo
                ? 'Grupo activado correctamente.'
                : 'Grupo desactivado correctamente.',
            'grupo'   => $grupo,
        ]);
    }

    // Reglas de salón, horas y cupo (el salón se guarda en mayúsculas y sin espacios)
    private function reglasGrupo(Request $request): array
    {
        $request->merge(['salon' => strtoupper(str_replace(' ', '', (string)$request->salon))]);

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

    // Dos grupos coinciden en el calendario si son del mismo subperiodo o si alguno dura todo el periodo.
    // Un grupo sin subperiodo (interno) choca con todos; uno de Externos 1 no choca con uno de Externos 2.
    private function mismoCalendario($consulta, ?int $subperiodoId, string$columna = 'subperiodo_id')
    {
        if ($subperiodoId) {
            $consulta->where(function ($q) use ($subperiodoId,$columna) {
                $q->whereNull($columna)->orWhere($columna,$subperiodoId);
            });
        }

        return $consulta;
    }

    // No se agregan ni se cambian grupos en un periodo o subperiodo concluido
    private function periodoConcluido(int $periodoId, ?int $subperiodoId)
    {
        $periodo = DB::table('periodos')->where('id',$periodoId)->first();

        if ($periodo &&$periodo->concluido_at) {
            return response()->json([
                'message' => "El periodo {$periodo->nombre} está concluido. Reábrelo en Periodos para agregar o cambiar grupos.",
            ], 422);
        }

        if ($subperiodoId) {
            $sub = DB::table('subperiodos')->where('id',$subperiodoId)->first();

            if ($sub &&$sub->concluido_at) {
                return response()->json([
                    'message' => "Externos {$sub->numero} ya está concluido. Reábrelo en Periodos para agregar o cambiar grupos.",
                ], 422);
            }
        }

        return null;
    }

    // Revisa que el salón no esté ocupado en ese periodo, subperiodo y horario
    private function salonOcupado(array $datos, ?int $ignorar = null)
    {
        $consulta = DB::table('grupos')
            ->where('periodo_id', $datos['periodo_id'])
            ->where('salon', $datos['salon'])
            ->where('hora_inicio', '<', $datos['hora_fin'])
            ->where('hora_fin', '>', $datos['hora_inicio'])
            ->when($ignorar, fn ($q) =>$q->where('id', '<>', $ignorar));

        $subperiodo = ! empty($datos['subperiodo_id']) ? (int)$datos['subperiodo_id'] : null;
        $choque =$this->mismoCalendario($consulta,$subperiodo)->first();

        if ($choque) {
            $de = substr($choque->hora_inicio, 0, 5);
            $a = substr($choque->hora_fin, 0, 5);

            return response()->json([
                'message' => "El salón {$datos['salon']} ya está ocupado de {$de} a {$a} en ese periodo.",
            ], 422);
        }

        return null;
    }

    // Revisa que el docente no tenga otro grupo activo a la misma hora en el periodo y subperiodo
    private function docenteOcupado(int $periodoId, ?int $subperiodoId, int$docenteId, string $inicio, string$fin, ?int $ignorar = null)
    {
        $consulta = DB::table('grupos')
            ->join('niveles', 'niveles.id', '=', 'grupos.nivel_id')
            ->join('users', 'users.id', '=', 'grupos.docente_id')
            ->where('grupos.periodo_id', $periodoId)
            ->where('grupos.docente_id', $docenteId)
            ->where('grupos.activo', true)
            ->where('grupos.hora_inicio', '<', $fin)
            ->where('grupos.hora_fin', '>', $inicio)
            ->when($ignorar, fn ($q) =>$q->where('grupos.id', '<>', $ignorar))
            ->select('users.name as docente', 'niveles.clave', 'grupos.hora_inicio', 'grupos.hora_fin');

        $choque =$this->mismoCalendario($consulta,$subperiodoId, 'grupos.subperiodo_id')->first();

        if ($choque) {
            $de = date('g:i A', strtotime($choque->hora_inicio));
            $a = date('g:i A', strtotime($choque->hora_fin));

            return response()->json([
                'message' => "{$choque->docente} ya tiene {$choque->clave} de {$de} a {$a}. Elige otro docente o cambia el horario.",
            ], 422);
        }

        return null;
    }

    private function mensajesGrupo(): array
    {
        return [
            'required'          => 'Por favor, especifique :attribute.',
            'exists'            => 'El valor seleccionado en :attribute no es válido.',
            'integer'           => 'El campo :attribute debe ser un número entero.',
            'min'               => 'El campo :attribute debe ser al menos :min.',
            'max'               => 'El campo :attribute no debe superar :max caracteres o unidades.',
            'salon.regex'       => 'El salón solo debe contener letras y números sin espacios.',
            'date_format'       => 'El campo :attribute no tiene un formato de hora válido.',
            'hora_fin.after'    => 'La hora de fin debe ser posterior a la hora de inicio.',
        ];
    }

    private function atributosGrupo(): array
    {
        return [
            'periodo_id'    => 'el periodo',
            'nivel_id'      => 'el nivel',
            'subperiodo_id' => 'el subperiodo',
            'docente_id'    => 'el docente',
            'salon'         => 'el salón',
            'hora_inicio'   => 'la hora de inicio',
            'hora_fin'      => 'la hora de fin',
            'cupo'          => 'el cupo',
        ];
    }
}