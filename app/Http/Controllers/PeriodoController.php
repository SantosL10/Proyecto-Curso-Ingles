<?php

namespace App\Http\Controllers;

use App\Models\Periodo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Controlador de periodos
class PeriodoController extends Controller
{
    public function index()
    {
        $hoy = now()->toDateString();

        $periodos = Periodo::orderByDesc('fecha_inicio')->get()->map(function ($p) use ($hoy) {
            // Próximo: aún no empiezan las clases. Concluido: ya terminaron.
            $estado = 'actual';
            if ($hoy < $p->fecha_inicio) {
                $estado = 'proximo';
            } elseif ($hoy > $p->fecha_fin) {
                $estado = 'concluido';
            }

            // Configurada solo si están las 4 fechas de inscripción
            $configurada = $p->insc_internos_inicio && $p->insc_internos_fin
                && $p->insc_externos_inicio && $p->insc_externos_fin;

            // Abierta: hoy cae dentro de las fechas de ese tipo
            $abiertaInternos = $p->insc_internos_inicio
                && $hoy >= $p->insc_internos_inicio && $hoy <= $p->insc_internos_fin;
            $abiertaExternos = $p->insc_externos_inicio
                && $hoy >= $p->insc_externos_inicio && $hoy <= $p->insc_externos_fin;

            return $p->toArray() + [
                'estado'                  => $estado,
                'inscripcion_configurada' => (bool) $configurada,
                'insc_internos_abierta'   => (bool) $abiertaInternos,
                'insc_externos_abierta'   => (bool) $abiertaExternos,
            ];
        });

        return response()->json($periodos);
    }   
    public function store(Request $request)
    {
        $datos = $request->validate($this->reglas(), $this->mensajes(), $this->atributos());

        return response()->json(Periodo::create($datos), 201);
    }

    public function update(Request $request, Periodo $periodo)
    {
        $datos = $request->validate($this->reglas($periodo->id), $this->mensajes(), $this->atributos());

        $periodo->update($datos);

        return response()->json($periodo);
    }

    // Guarda las fechas de inscripción de un periodo (se capturan desde Inscripciones)
    public function inscripcion(Request $request, Periodo $periodo)
    {
        // La inscripción puede abrirse antes de las clases y hasta el fin de clases del periodo
        $limite = 'before_or_equal:' . $periodo->fecha_fin;

        $mensajes = array_merge($this->mensajes(), [
            'before_or_equal' => 'El campo :attribute no puede ser posterior al fin de clases ('
                . date('d/m/Y', strtotime($periodo->fecha_fin)) . ').',
        ]);

        $datos = $request->validate([
            'insc_internos_inicio' => 'required|date',
            'insc_internos_fin'    => ['required', 'date', 'after_or_equal:insc_internos_inicio'],
            'insc_externos_inicio' => 'required|date',
            'insc_externos_fin'    => ['required', 'date', 'after_or_equal:insc_externos_inicio'],
        ], $mensajes, $this->atributos());

        $periodo->update($datos);

        return response()->json($periodo);
    }

    private function reglas(?int $ignorar = null): array
    {
        return [
            'nombre'       => ['required', 'string', 'max:50', Rule::unique('periodos', 'nombre')->ignore($ignorar)],
            'fecha_inicio' => 'required|date',
            'fecha_fin'    => 'required|date|after_or_equal:fecha_inicio',
        ];
    }
}