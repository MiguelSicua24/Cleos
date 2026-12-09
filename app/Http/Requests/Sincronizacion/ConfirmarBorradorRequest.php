<?php

namespace App\Http\Requests\Sincronizacion;

use Illuminate\Foundation\Http\FormRequest;

class ConfirmarBorradorRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Solo el emprendedor con tienda; el controlador además verifica que el borrador sea de su tienda.
        return $this->user() !== null && $this->user()->local !== null;
    }

    public function rules(): array
    {
        return [
            'nombre'        => ['required', 'string', 'max:100'],
            'descripcion'   => ['nullable', 'string', 'max:255'],
            'marca'         => ['nullable', 'string', 'max:80'],
            'id_categoria'  => ['required', 'integer', \Illuminate\Validation\Rule::exists('categoria', 'id_categoria')->where('estado', 'ACTIVO')],
            'talla'         => ['nullable', 'string', 'max:20'],
            'color'         => ['nullable', 'string', 'max:30'],
            'precio'        => ['required', 'numeric', 'min:0', 'max:99999999'],
            'stock_inicial' => ['required', 'integer', 'min:0', 'max:100000'],
            'stock_minimo'  => ['required', 'integer', 'min:0', 'max:100000'],
            'imagenes'      => ['nullable', 'array', 'max:5'],
            'imagenes.*'    => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required'        => 'Escribe el nombre del producto.',
            'id_categoria.required'  => 'Elige en qué categoría va el producto.',
            'id_categoria.exists'    => 'Esa categoría no está disponible. Elige otra.',
            'precio.required'        => 'Escribe el precio. Ejemplo: 45000.',
            'precio.numeric'         => 'El precio debe ser un número, sin puntos ni letras. Ejemplo: 45000.',
            'precio.min'             => 'El precio no puede ser negativo.',
            'stock_inicial.required' => 'Escribe cuántas unidades tienes. Si no tienes, escribe 0.',
            'stock_inicial.integer'  => 'La cantidad debe ser un número entero.',
            'stock_minimo.required'  => 'Escribe desde cuántas unidades quieres que te avisemos. Si no quieres aviso, escribe 0.',
            'stock_minimo.integer'   => 'Debe ser un número entero.',
            'max'                    => 'Es muy largo: máximo :max caracteres.',
            'imagenes.*.image'       => 'El archivo debe ser una foto.',
            'imagenes.*.mimes'       => 'Las fotos deben ser JPG, PNG o WEBP.',
            'imagenes.*.max'         => 'Cada foto puede pesar máximo 2 MB.',
        ];
    }
}
