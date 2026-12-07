<?php

namespace App\Http\Controllers;

use App\Models\Nivel;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Controlador de niveles
class NivelController extends Controller
{
    public function index()
    {
        $niveles = Nivel::orderBy('tipo')->orderBy('orden')->get();
        return response()->json($niveles);
    }

    public function store(Request $request)
    {
        $datos = $request->validate([
            'tipo'   => 'required|in:interno,externo',
            'clave'  => 'required|string|max:20|unique:niveles,clave',
            'nombre' => ['required', 'string', 'max:50', Rule::unique('niveles')->where('tipo', $request->tipo)],
            'orden'  => ['required', 'integer', 'min:1', 'max:255', Rule::unique('niveles')->where('tipo', $request->tipo)],
        ], $this->mensajes(), $this->atributos());

        $nivel = Nivel::create($datos);

        return response()->json([
            'message' => 'Nivel registrado correctamente.',
            'nivel'   => $nivel,
        ], 201);
    }

    public function update(Request $request, Nivel $nivel)
    {
        $datos = $request->validate([
            'tipo'   => 'required|in:interno,externo',
            'clave'  => ['required', 'string', 'max:20', Rule::unique('niveles', 'clave')->ignore($nivel->id)],
            'nombre' => ['required', 'string', 'max:50', Rule::unique('niveles')->where('tipo', $request->tipo)->ignore($nivel->id)],
            'orden'  => ['required', 'integer', 'min:1', 'max:255', Rule::unique('niveles')->where('tipo', $request->tipo)->ignore($nivel->id)],
        ], $this->mensajes(), $this->atributos());

        $nivel->update($datos);

        return response()->json([
            'message' => 'Nivel actualizado correctamente.',
            'nivel'   => $nivel,
        ]);
    }

    private function mensajes(): array
    {
        return [
            'required' => 'Por favor, especifique :attribute.',
            'integer'  => 'El campo :attribute debe ser un número entero.',
            'min'      => 'El campo :attribute debe ser al menos :min.',
            'max'      => 'El campo :attribute no debe superar :max caracteres o unidades.',
            'unique'   => 'Ya existe un registro con :attribute.',
            'in'       => 'El :attribute seleccionado no es válido.',
        ];
    }

    private function atributos(): array
    {
        return [
            'tipo'   => 'el tipo',
            'clave'  => 'la clave',
            'nombre' => 'el nombre',
            'orden'  => 'el orden',
        ];
    }
}