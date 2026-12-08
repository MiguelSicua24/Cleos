<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GuardarProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $idLocal = $this->user()->local?->id_local;

        return [
            'nombre' => ['required', 'string', 'max:100'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'marca' => ['nullable', 'string', 'max:80'],
            'cantidad_mayorista' => ['nullable', 'integer', 'min:2', 'max:1000000'],
            'codigo_referencia' => [
                'nullable', 'string', 'max:50',
                Rule::unique('producto', 'codigo_referencia')
                    ->where('id_local', $idLocal)
                    ->ignore($this->route('id'), 'id_producto'),
            ],
            'categorias' => ['nullable', 'array'],
            'categorias.*' => [
                'integer',
                Rule::exists('categoria', 'id_categoria')->where('estado', 'ACTIVO'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Este campo es obligatorio.',
            'max' => 'No puede superar :max caracteres.',
            'codigo_referencia.unique' => 'Ya tienes un producto con ese código de referencia.',
            'categorias.*.exists' => 'Una de las categorías elegidas no está disponible.',
            'cantidad_mayorista.min' => 'El mínimo mayorista debe ser al menos 2 unidades.',
            'cantidad_mayorista.integer' => 'El mínimo mayorista debe ser un número entero.',
        ];
    }
}